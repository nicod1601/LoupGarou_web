# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Groups of friends from the same class who play Loup-Garou together on computers. Some of them are in the same room, others are in other rooms: talking out loud only works for part of the group. Each player has their own screen, and neighbours can see it. All of them speak French. Both regulars and newcomers to the roles play.

## Product Purpose

Run a game of Loup-Garou (Werewolf) online without paper cards. The site deals the roles, wakes each role at night, collects the night choices and the village votes, applies the rules, and reveals everything at the end. The game is run either by a human game master or by the site itself (automatic game master). Success means a group can start a game in a few minutes and play to the end without anyone having to explain the screen.

## Positioning

A game that keeps the roles secret even when screens are visible: hold-to-see card, and at night (automatic mode) everyone clicks fireflies so nobody can tell who is playing. Night steps, timers and the tie-break rock-paper-scissors work without a narrator.

## Operating Context

- Mostly desktop computers (school PCs), large landscape screens, mouse and keyboard. Phones remain possible, but secondary.
- Screens can be seen by neighbours: anything secret must be hidden by default.
- Players spread across several rooms: oral discussion is not always possible.
- Table mode (same room, one phone each, human game master speaking aloud): a player's own actions go through the phone and the master sees them all; information a player receives without asking (lovers, infected, charmed, wild child turned wolf) is given by the master's touch, and the phone shows it only after the master confirms it. Players' screens look identical during the day, nothing vibrates, night screens are dark.
- No WebSocket: each screen refreshes every 3 seconds (polling `/parties/{id}/etat`) and only re-renders when its contents change.
- School network: avoid external dependencies (fonts and assets are served by the site).

## Capabilities and Constraints

- Laravel 13, Blade, Tailwind CSS 4, plain JavaScript (Vite), PostgreSQL for Docker deployments.
- 29 roles described in `config/loupgarou.php` (team, description, illustration, night steps). Five roles are played by voice and are not available with the automatic game master.
- Phases: waiting room, intro, night (successive steps), day (debate), vote, tie, hunter, dusk, end (recap).
- Features: notes of suspicion, debate and vote timer, ghost mode, relaunch with the same players, profile statistics, automatic game master (fireflies, rock-paper-scissors).
- The game rules are frozen until the end of the project: the redesign does not change them.
- No text chat (decided): players point at each other by clicking directly on the players, which leaves a barely visible mark, then confirm. The night firefly mini-game exists so these clicks blend in with everyone else's.

## Brand Commitments

- Name: « Loup-Garou ».
- Logo: `public/images/logo.svg` (wolf head on a moon), kept as is.
- The role illustrations (`public/images/roles/*.svg`) may be redrawn.
- Interface language: French, familiar "tu".
- To avoid (user's word): gore or horror, and the overloaded "fantasy video game" look (gilding and medieval ornaments everywhere).

## Evidence on Hand

- 29 role illustrations in SVG, `public/images/roles/`.
- Role texts (names, descriptions, night instructions) in `config/loupgarou.php`.
- No testimonials, statistics or public audience to show: do not invent any.

## Product Principles

1. Secret by default: a screen seen over the shoulder reveals nothing.
2. Always know what to do now: the phase, my action and the time left are readable at a glance from across the table.
3. The game runs itself: no step should require an explanation from the game master.
4. Same rules for everyone: the interface never betrays a role through its rhythm, its sounds or its animations.

## Accessibility & Inclusion

Readable on old school monitors (contrast, sizes). Everything usable with mouse and keyboard. Respect reduced motion.
