### Fixed

- An ID sent with a leading zero, such as "007", or with more than 18 digits is no longer read as a product, an order or an image: the Mixed pack's wheels, the specs sheet's `pack_wheels` and `layer_image` cells, the Layer image field, a ready build's rider photo and the assembly ticket's orders each read it as every other ID is read (COH-5, D-2020).
