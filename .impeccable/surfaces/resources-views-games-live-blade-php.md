---
version: 1
slug: "resources-views-games-live-blade-php"
primary_target: "resources/views/games/live.blade.php"
related_targets: ["resources/views/layouts/app.blade.php"]
---

# Game screen and site: Loup-Garou

Scope: the whole site, centred on the game screen (live.blade and its partials). Mode: experience. The game leads from the first viewport.
Audience: classmates on school PCs, sometimes in different rooms; screens can be seen by neighbours.
Task: know your phase, your role (hidden), your action and the time left; point at a player on the map, then confirm.
Constraints: system fonts only (user's choice, no download); no text chat; rules frozen; 3 s polling.

## Direction contract

THESIS: The game is played on the village map: each player is a numbered house placed on a topographic map, lit while they live, dark once they die. Night darkens the map. Refuses the purple-and-gold fantasy theatre and the generic grid of cards.

OWN-WORLD: Night ink-blue map ground (#0f1a2b), map-blue contour lines, deep green forest, river blue, lamp yellow for lit houses and the main action, a mark red for the night's target. Condensed road-sign capitals (Bahnschrift, then condensed system fonts) for place names and numbers, system sans for text. Legend, cartouche and scale bar as the components; drawn pictograms instead of emoji.

STORY: You see the village and who is still alive; the legend tells you what to do now; you click a house (a discreet pencil circle appears), you confirm. At night, everyone clicks fireflies in the forest of the same map: nobody can tell who is playing.

FIRST VIEWPORT: PC 1440×900. Left, the 380 px legend column: map cartouche (game name, phase, step x/y), hidden role card, current instruction, timer, confirm button. Centre and right, the map full height with the houses around the square, a scale bar and a compass rose. The journal folds out at the bottom right of the map.

FORM: Candidate 3 of 7 (village map), raised by: strict numbered night sequence (film), vote count by name size (boxing poster), absence drawn with care (7-segment), full keyboard 1-9 + Enter (BBS). seed:94e8c13e1fca0da9

FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance
