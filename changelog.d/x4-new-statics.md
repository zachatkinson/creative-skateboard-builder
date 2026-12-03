### Changed

- The uninstall's removal of the erased times is `Install\ErasedTimes::delete()`, and the renditions step's run size `Install\Migrations\RenditionsRunSize::PARTS`, not new members of classes 1.6.0 shipped. A unit test refuses a new public constant or static method on such a class that only its own class reaches (the second pass's CORE-8, D-1612).
