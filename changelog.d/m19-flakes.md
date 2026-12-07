### Fixed

- A Next pressed just before a pick's answer arrived, and let go just after, was lost where the answer moved Next from under the pointer, as the phone bar's Next moves when the step grows or shrinks. The builder now takes that press (#251, D-2180).
- Where PHP's GD is built against the system's libgd, as Ubuntu's and Homebrew's PHP are, and Imagick is not loaded, a build with a blurred layer got no picture: that GD refuses bicubic scaling. The blur now falls back to Catmull-Rom scaling (#265, D-2181).
