<?php

namespace CustomDisplayAddress\Services;

use App\Models\Node;
use App\Models\Server;
use App\Models\User;
use CustomDisplayAddress\Models\DisplayAddressGlobalSetting;
use CustomDisplayAddress\Models\DisplayAddressNodeSetting;
use CustomDisplayAddress\Support\DisplayHostname;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class DisplayAddressService
{
    public function nodeHostname(Node $node): ?string
    {
        return $this->nodeHostnameForNodeId((int) $node->getKey());
    }

    public function nodeHostnameForNodeId(int $nodeId): ?string
    {
        return $this->validStoredHostname(
            DisplayAddressNodeSetting::query()
                ->where('node_id', $nodeId)
                ->value('hostname')
        );
    }

    public function globalHostname(): ?string
    {
        return $this->validStoredHostname(
            DisplayAddressGlobalSetting::query()
                ->where('id', DisplayAddressGlobalSetting::SINGLETON_ID)
                ->value('hostname')
        );
    }

    /**
     * Resolve the effective hostname and its source for a server.
     *
     * Priority: node override -> global default -> allocation fallback.
     * Legacy server-specific rows are intentionally ignored so they cannot override node hostnames.
     *
     * @return array{hostname: ?string, source: 'node'|'global'|'allocation'}
     */
    public function resolve(Server $server): array
    {
        if ($server->node_id) {
            $nodeHostname = $this->nodeHostnameForNodeId((int) $server->node_id);

            if ($nodeHostname !== null) {
                return ['hostname' => $nodeHostname, 'source' => 'node'];
            }
        }

        $globalHostname = $this->globalHostname();

        if ($globalHostname !== null) {
            return ['hostname' => $globalHostname, 'source' => 'global'];
        }

        return ['hostname' => null, 'source' => 'allocation'];
    }

    public function displayAddressFor(Server $server): ?string
    {
        $hostname = $this->resolve($server)['hostname'];

        if ($hostname === null) {
            return null;
        }

        $allocation = $server->allocation;

        if ($allocation === null) {
            return null;
        }

        if (! is_string($allocation->ip) || filter_var($allocation->ip, FILTER_VALIDATE_IP) === false) {
            return null;
        }

        return DisplayHostname::format($hostname, $allocation);
    }

    public function setNode(User $user, Node $node, mixed $value): void
    {
        if (! $user->isAdmin() || ! $user->can('update', $node)) {
            throw new AuthorizationException('You are not authorized to configure the display address for this node.');
        }

        $hostname = $this->validSubmittedHostname($value, 'custom_display_hostname');

        if ($hostname === null) {
            DisplayAddressNodeSetting::query()
                ->where('node_id', $node->getKey())
                ->delete();

            return;
        }

        DisplayAddressNodeSetting::query()->updateOrCreate(
            ['node_id' => $node->getKey()],
            ['hostname' => $hostname],
        );
    }

    public function setGlobal(User $user, mixed $value): void
    {
        if (! $user->isAdmin() || ! $user->can('update plugin')) {
            throw new AuthorizationException('You are not authorized to configure the global display address.');
        }

        $hostname = $this->validSubmittedHostname($value, 'default_display_hostname');

        if ($hostname === null) {
            DisplayAddressGlobalSetting::query()
                ->where('id', DisplayAddressGlobalSetting::SINGLETON_ID)
                ->delete();

            return;
        }

        DisplayAddressGlobalSetting::query()->updateOrCreate(
            ['id' => DisplayAddressGlobalSetting::SINGLETON_ID],
            ['hostname' => $hostname],
        );
    }

    private function validSubmittedHostname(mixed $value, string $errorKey): ?string
    {
        if ($value !== null && ! is_string($value)) {
            throw ValidationException::withMessages([
                $errorKey => [DisplayHostname::invalidMessage()],
            ]);
        }

        $hostname = DisplayHostname::normalize($value);

        if ($hostname !== null && ! DisplayHostname::isValid($hostname)) {
            throw ValidationException::withMessages([
                $errorKey => [DisplayHostname::invalidMessage()],
            ]);
        }

        return $hostname;
    }

    private function validStoredHostname(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $hostname = DisplayHostname::normalize($value);

        if ($hostname === null || ! DisplayHostname::isValid($hostname)) {
            return null;
        }

        return $hostname;
    }
}
