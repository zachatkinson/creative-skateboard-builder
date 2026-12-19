### Changed

- My builds opens faster for a customer with many saved builds. A page of 100 builds read each build's kit and its parts from the shop again for every build, and now reads each once for the page: about 550 ms became about 140 ms on the machine measured (D-3745).
- For developers: the state route's benchmark under Redis starts its cold request with the runtime cache emptied and the server warm, as a shop's first request in a process is, and holds the request after an emptied server by its count of cache misses, not its time (D-3745).
