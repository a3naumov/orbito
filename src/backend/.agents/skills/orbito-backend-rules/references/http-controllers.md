# HTTP controllers

Declare every HTTP controller as a `final readonly class`, including invokable
controllers and controllers without properties. Use standalone classes.
Symfony's `AbstractController` is incompatible with a readonly subclass.

Inject dependencies shared by several actions through typed constructor
properties. An action can receive its own use case as a method argument.
Keep request data in action arguments and local variables. A readonly
property can still reference a mutable object.
