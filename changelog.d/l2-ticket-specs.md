### Changed

- Which specs the assembly ticket shows is chosen by `Order\TicketSpecs`. `WorkshopWords::ticketSpecs()` is deprecated and calls it, and the `cbuild_ticket_specs` filter is unchanged (the cohesion review's C-97, D-1314).
