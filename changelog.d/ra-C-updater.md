### Security

- An update package another plugin's filter has already downloaded for this plugin is held to the release's published SHA-256 too, and refused and deleted on a mismatch (D-1760).

### Changed

- Dashboard > Updates > Check again forgets the manifest through the source the updater holds, and the update requests' user agent is written once, as `Updates\ReleaseAgent::NAME`. A checksum mismatch now says "Check for updates again, then update." (D-1760).
