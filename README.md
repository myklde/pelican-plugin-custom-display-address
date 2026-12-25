# Custom Display Address

A Pelican Panel plugin that replaces the server address displayed in the console overview with a custom hostname or IP address, such as a public IP or DynDNS address.

This helps users identify the correct address to connect to instead of accidentally using an inaccessible internal IP.

## Configuration

- **Global:** Admin → Plugins → Custom Display Address → Settings
- **Per Node:** Admin → Nodes → Edit Node → Display Address

Node-specific addresses override the global default. If no custom address is configured, the original server address is displayed.

The plugin only changes the displayed address. Actual server allocations, IP addresses, ports, and network settings remain unchanged.

## License

Proprietary. See [LICENSE](https://github.com/myklde/pelican-plugin-custom-display-address/blob/main/LICENCE).
