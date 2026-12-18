# ADR-006 — One Final Class per Failure

**Status:** Accepted (3.0.0; amends ADR-005)
**Date:** 2026-12-18

## Context

KaririCode Specification 4.8.1 §8.4 (errata E-073 to E-076) settles the
shape of a failure: each failure a component raises is a final class on
the base of its family; its private constructor fixes the code; each
public static named constructor states one rule and takes no text from its
caller. The family follows who can fix the failure: a call the calling code
got wrong is a Configuration failure (E-076). E-047 keeps what a client
sent out of messages.

kariricode/query-filter 2.0.0 kept two classes for twelve codes (ADR-005).
`InvalidQueryException::invalidInput()`, `invalidValue()`, `invalidSort()`,
`invalidPage()` and `PolicyException::invalidPolicy()` took the rule as
text from their callers, so one constructor stood for up to nine rules.
Messages repeated a field or an operator the client sent when it looked
like a plain name. Four rules sat in a family that does not name who fixes
them: a compiler given a node other than Condition and Group, a Group
without nodes, sorts that are not a list of Sort, and a Page below one were
Validation failures, although QueryParser never builds any of them: only
the application's own code does.

## Decision

- **One final class per code.** Thirteen final classes, one per
  `QueryFilterCode` case, each with a private constructor that fixes its
  code, such as `UnknownFieldException` (4301), `InvalidValueException`
  (4303), `InvalidSortException` (4308) and `InvalidPolicyException`
  (4370). Each rule has its own named constructor: thirty-five in all. The
  README lists them.
- **The 2.x names stay as interfaces.** `InvalidQueryException`
  (4300–4309) and `PolicyException` (4370, 4371) become interfaces of their
  codes, so a `catch` of them keeps working. `QueryFilterException` stays
  the marker of every failure and declares `$errorCode`.
- **A new code for the application's own query objects (E-076).**
  `UnsupportedQueryException` (4372, Configuration) takes the four rules
  only the application's code can break. A request still never reaches
  them: QueryParser builds only nodes, groups, sorts and pages the package
  takes.
- **Nothing the client sent in a message (E-047).** A field or an operator
  the client named is typed data only (`$field`, `$operator`). The names in
  messages are the policy's own, quoted, and the limits are the policy's
  numbers. `InvalidValueException::notOfType()` states what the value must
  be from the field's type and the operator, so `Condition::expected()`,
  which existed only for that message, goes.

## Consequences

### Positive

- An API reads the class, or catches an interface as before; each rule has
  one wording, written once in its class.
- A response or a log never carries a name the client made up, plain or
  not.
- A client is never told it sent something wrong when the application built
  a query object of the wrong form: 4372 is a Configuration failure, a 500.

### Negative

- A major release: the named constructors change, a `catch` of
  `Validation` no longer takes the four rules of 4372, and
  `Condition::expected()` is gone. The README's "Upgrading from 2.x" maps
  every 2.x named constructor.
- A client that read the unknown field or operator from the message reads
  it from the error's data instead.

## Alternatives Considered

- **Keep the two classes.** Rejected: §8.4 gives each code its class.
- **Keep the four rules under 4300, 4308 and 4309.** Rejected: those codes
  are Validation failures, which tell the client to fix its request; the
  client can fix none of the four.
- **Keep plain names in messages.** Rejected: E-047 leaves no exception for
  names, and the error's data carries them to whoever needs them.

## References

- KaririCode Specification 4.8.1 §8.4; errata E-047, E-073 to E-076.
- ADR-001; ADR-005.
