# LogiFlow Dispatch design system

## Audit and pilot scope

The Laravel web routes render Blade views and the browser fetches operational data from the existing Sanctum API. The admin layout bundles Tailwind CDN configuration, navigation, and session controls. The overview uses Leaflet. The Astro pages are separate design references.

- Overview used four equal, elevated metric cards and competing focus between the queue and map. The pilot makes the queue the widest region and places status distribution above the map.
- Jobs used large rows, all-caps status badges, disconnected search, and two inactive toolbar icons. The pilot puts the search and status control together above the table and adds a range and pagination.
- The existing fixed sidebar consumes 280 pixels at all screen widths. The pilot uses a 224-pixel desktop rail and a native dialog for navigation on narrow screens.
- Failed requests could leave a loading row in place. The pilot provides a retry action and distinguishes an empty queue from a search with no matches.

The pilot applies to Overview and Jobs. Review the rendered pages before adopting the layout on other routes.

## Tokens

| Role | Token | Value |
| --- | --- | --- |
| Page | `--canvas` | `#f5f7fa` |
| Navigation and panels | `--surface` | `#ffffff` |
| Primary text | `--ink` | `#18233b` |
| Secondary text | `--muted` | `#53627a` |
| Dividers | `--line` | `#dce3ed` |
| Primary action and focus | `--accent` | `#2451bf` |

Use system sans with tabular numerals in metrics and schedules. Use 28 px for page titles, 16 px for section headings, and 13–14 px for table and control text. Space related controls by 8–12 px and sections by 20–28 px. Use 6 px corners for controls and 8 px for grouped surfaces. Reserve status colors for job state and data feedback.

## Patterns

- Use one page title and one primary action. Group navigation by operations, workforce, and administration.
- Use a compact table header, a single quiet divider per row, and sentence-case status labels. Pair each dot with text. Keep the table horizontally scrollable at narrow widths while page controls wrap.
- Use native input, select, button, and dialog elements. Keep visible focus, a skip link, control labels, table headers, and async announcements.
- Use horizontal status bars for counts from the current jobs response. Always display their labels and values. The map provides site context and reports when it cannot load.
- Reuse the pilot Blade layout, page heading partial, CSS tokens, and shared rendering helpers. Keep endpoint paths, authorization, and source data semantics in place.

## Pilot verification

Overview retains the 15-second polling interval, preserves its last successful data on refresh failure, and provides manual refresh. The status chart uses current totals and the map retains interactive job markers. The pilot uses an attributed OpenStreetMap base layer after the previous CARTO endpoint returned an API-key placeholder.

Jobs filters and page are encoded in the URL. Search and status changes reset pagination. The result count, status options, and pagination all operate on the existing jobs response. Both tables have a contained scroll region with sticky column headings so their controls stay within reach.

Browser review uses synthetic responses from a temporary local fixture. Screenshots do not contain customer or staff records.

## Approved admin rollout

The dispatch shell also serves Technicians, Teams, Workshops, Time & audit, Analytics, Settings, and New dispatch. Staff counts and reporting totals use the metric strip. Personnel and location tables share the same density and scroll behavior. Directory and audit searches sit beside their relevant data. Registration, team membership, workshop editing, and map selection use native dialogs with a common header, body and action spacing.

The rollout retains the existing Blade utilities for form and table structure. Shared components and dispatch tokens define the new presentation. Settings remains a labeled sample-data preview, and its existing demo actions and the time-log export placeholder have no new backend behavior.

The rollout was checked in Chrome at desktop, tablet, and phone widths. Fixture tests covered directory search, audit filters, analytics search, retry, modal keyboard navigation and focus, location selection, and the original request methods and payloads for registration, credential reset, team membership, workshops, and dispatch creation.

### Workflow dialogs

Use the shared `workflow-dialog` shell for dashboard forms and confirmations. Keep context in the header, fields in a scrollable body, and actions in a separate footer. Use `dialog-wide` for records and media. Allocation records use a table at desktop widths and stack into reading order below 680 px. Use sentence-case action labels and reserve the danger treatment for destructive actions.

### Flutter field app

Use a warm neutral canvas with deep green for primary actions. Today uses a single dark assignment panel for the current or next job, followed by the queue and completed hours. The same job row appears on Today and Jobs, where search and status filters narrow the queue. Site and service information scroll independently of the job’s bottom action area.

Use system sans and semantic status text. Keep supporting text readable in daylight, touch targets at least 48 dp for primary actions, and the connection setting behind the Account expansion row. The design uses the upstream UI/UX Pro Max recommendations for fast scanning, a restrained app shell, and flat surfaces.

### Dispatch board

Put exception handling before aggregate counts and the service map. Use one panel with two views: Needs attention filters jobs by issue, while Schedule groups a Sri Lanka calendar day by assignee or time. Each row keeps job identity, assignment, schedule, and action visible at narrow widths. Job activity, photos, and dispatch corrections use the shared native dialog patterns.
