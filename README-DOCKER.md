# Running contentshell with Docker

A self-contained local deployment of the RACHEL contentshell. Purely
additive to the upstream project — no tracked upstream files are
modified; everything lives in `docker-compose.yml`, `docker/`, and
`.gitignore`.

**Who this is for:** contributors who want a working RACHEL to develop
and test against, and anyone who wants to try RACHEL (with Kolibri and
Kiwix/ZIM content) on an ordinary Mac/Windows/Linux machine with one
command. It is not a replacement for RACHEL device images — it mirrors
the device topology precisely so that upstream code runs unmodified.

## Quick start

```bash
docker compose up -d
```

Then open **http://localhost** — that's it.

On the very first run the web container bootstraps itself (watch with
`docker compose logs -f web`):

1. Creates the admin database on the first page load.
2. Hides the DataPost and Moodle tiles — their companion services
   (satellite mail infrastructure / a Moodle install) only exist on real
   RACHEL hardware. Unhide them any time from the admin panel.

No content is downloaded automatically — install the modules you want
(see below). Two small, fully static ones that work well for a quick
test are `en-blockly-games` (~4 MB) and `en-medline_plus-static`
(~115 MB).

Kolibri starts alongside and is linked from the homepage tile. On first
use it shows its own setup wizard at http://localhost:9090 (create the
admin account, then import content channels through its admin UI — the
channel list then appears inside the RACHEL homepage tile).

## Ports

| Port | Service |
|------|---------|
| 80   | contentshell (Apache + PHP), and `/kiwix` proxied to kiwix-serve |
| 9090 | Kolibri |

Kiwix runs inside the web container's network namespace on internal
port 8082 (8080/8081 are Kolibri's) and is reached through Apache's
`/kiwix` reverse proxy — the same-origin path RACHEL's ZIM modules
expect. No extra host port needed.

The port layout mirrors a real RACHEL device: module tiles hardcode
`host:9090`-style links and `127.0.0.1:9090` availability checks, so
contentshell must be on port 80 (portless `HTTP_HOST`) and Kolibri on
9090 of the same network namespace. Don't remap them.

## Admin panel

http://localhost/admin/modules.php — default login `admin` / `Rachel+1`.

## Dev-friendly cache policy

Responses are served with `Cache-Control: no-cache`
(`docker/apache-dev-cache.conf`) so file edits appear on plain reload —
browsers otherwise heuristically cache CSS/JS and show stale versions.
Real RACHEL devices benefit from client caching; this setting is
deliberate for a development checkout only. Delete that conf file (and
its mount in `docker-compose.yml`) if you want device-like caching.

## Installing more content modules

Browse the catalog at https://rachel.worldpossible.org/content, then:

```bash
rsync -Pavz rsync://rachel.worldpossible.org/rachelmods/<module-name> modules/
```

Reload the homepage — modules self-register. Downloaded modules are
gitignored (only the three stubs bundled upstream are tracked).

ZIM-based modules (Wikipedia, Wiktionary, Vikidia, and other Kiwix
content) work too: the kiwix service auto-discovers `*.zim` files
anywhere under `modules/`. After adding or removing a ZIM module, run
`docker compose restart kiwix` (the equivalent of the kiwix restart the
admin panel performs on real devices). A small test module:
`en-vikidia` (~113 MB kids' encyclopedia).

## Resetting

- Fresh contentshell state: `rm admin/admin.sqlite admin/.docker-first-run-done`
  then `docker compose up -d --force-recreate`.
- Fresh Kolibri: `docker compose down -v` (deletes the Kolibri data
  volume; contentshell state lives in the repo checkout, not a volume).

Note: always restart/recreate the whole stack rather than the `web`
container alone — Kolibri shares web's network namespace, so a
recreated `web` strands the old `kolibri` container (symptom: "No such
container ... joining network namespace" / Kolibri tile shows
unavailable). `docker compose up -d --force-recreate` fixes it.
