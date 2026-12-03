### Fixed

- An admin request that began on 1.6.0 and loaded its form fields no longer fails after the update with a call 1.6.0's `Admin\Form\Field` lacks. `Field::rows()` takes 1.6.0's parameters again, and its list methods and `ROWS_LIMIT` are back as `@api`. This release's lists are made with `Admin\Form\RowsField::of()`, and a note becomes a field's help through `Admin\Form\FittedHelp::on()`. A unit test requires each method both releases have to take the same arguments in both (D-1614).
