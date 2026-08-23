# Design

`timelessState(config)` is the single Alpine-facing state machine. It owns
state initialization, named events, persistence effects, filter URL creation,
and navigation effects. Views provide only server data through `config`.

The stylesheet graph has one application node: `assets/app.css`. Carousel rules
live there so an element's class can be followed to one referential CSS file.

