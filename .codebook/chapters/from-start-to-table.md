---
title: From start to table
summary: What happens between pressing a button and a row in the table.
kind: concept
needs: [what-it-is]
---

## It starts

Filament sends an event just before an action runs, after its form was found valid. Livewire tells when a method of a component is called. In your
own code, `measure` does it.

```codebook
show: src/Support/Watcher.php#Watcher.start
```

Measurements stand on a stack, because an action may run another. Each one only remembers where the counters stood, so the outer one includes
what the inner one did.

## It ends

```codebook
show: src/Support/Watcher.php#Watcher.close
```

Everything above the measurement leaves the stack with it. Those are actions that never told they ended, for example because Filament halted them.
They are not stored.

An exception counts as a failure, except the ones in `ignore_exceptions`: a form that was filled in wrongly is no failure of the action.

## It is told, then stored

`ActionMeasured` goes out at once. The Pulse recorder listens to it, and an application can too. The row waits until the response was sent, or until the command
or job ends.

```codebook
show: src/Support/Watcher.php#Watcher.keep
```

A command that measures thousands of rows does not wait: it stores each time the buffer is full. Those inserts are not counted as queries of the
action.

```quiz
ask: A Filament action measures a piece of code inside it. Which queries does the outer run count?
right: Its own and those of the piece inside
wrong: Only its own, the inner ones are taken off
wrong: None, because the inner measurement resets the counter
why: No counter is ever reset. Each measurement notes where the count stood when it began.
```
