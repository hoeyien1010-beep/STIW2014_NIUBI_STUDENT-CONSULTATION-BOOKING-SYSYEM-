# Student Consultation Booking – Design & Code Handoff (`student_2.html`)

## 1. Quick Summary for Teammates
`student_2.html` is a standalone HTML/CSS/JS student dashboard for browsing open lecturer & counseling consultation slots, booking slots, requesting custom slots, setting reminders, checking activity updates, requesting reschedules, and tracking/canceling/deleting requests.
- **Data storage:** Everything runs in the browser via `localStorage` (`cb_users`, `cb_slots`, `cb_requests`, `cb_session`, `cb_lang`, `cb_reminders`, `cb_updates`).
- **Languages supported:** English (`en`) and Bahasa Melayu (`bm`) via the `T` dictionary and `t(key, params)` helper.
- **View modes:** Available Slots and My Requests support both **List** and **Card** layouts (`state.view.slots` and `state.view.reqs`).
- **Key interactions:**
  - **Radial glass option menu (`.radial`)** on `Pending` & `Approved` requests for **Remind**, **Edit** (reschedule via `changeRequest`), and **Cancel**.
  - **Two-click morphing delete button (`.fab-del`)** on `Rejected` requests that morphs the hamburger icon into a trash can before permanently removing the record.
  - **Gravity-driven broken-glass shatter physics** (`buildFracture`) when canceling or deleting a request card.
  - **Updates** origin-aware dropdown menu below **Reset Demo Data**, with an auto-pulsing red unread badge.
  - **Book Consultation Slot (`#bookOv`)** modal with a larger responsive header (`clamp(26px, 3vw, 30px)`) and rotated calendar watermark SVG (`.head-mark`).
  - **Booking Confirmed (`#bookedOkOv`)** popup with a layered green gradient checkmark (`#okG`), radial halo, double expanding pulse ring (`okRing`), and 3-second edge-stroke close countdown.
  - **Double-Booking Conflict (`#failOv`)** red-accent glass modal replacing the legacy inline alert. Closing `#failOv` triggers a `1000ms` bubble float-and-pop exit animation (`popSlot()`) on unavailable slot cards before the list reflows (`localStorage` is updated immediately on conflict).
  - **Request a Slot (`#reqOv`)** modal featuring sticky liquid slide toggles (`liquidFrame()` + `.lq-trail`) on `#rqType` and `#rqMode`, plus bilingual shortcut chips (`rqChips`) inside `.reason-box` supporting multi-select (`; ` appending) and custom typing.
  - **Request Sent (`#reqOkOv`)** popup with a 3D paper plane loop flight animation (`.plane3d` flying above the modal via `.flying`) that morphs into a green checkmark, paired with a 3-second edge-stroke close countdown (`#reqOkClose`).
  - **Reduced motion:** All new and existing animations include `prefers-reduced-motion` fallbacks.

## 2. Exact Names & Contracts to Keep Consistent
If you create another page (like lecturer/counselor/admin/login) or redesign parts of the UI, keep these exact names so everything connects cleanly:

### Storage Keys (`K`)
- `cb_users`: array of `{ id, name, role }` (e.g., `S1001`, `Aisyah Rahman`, `student`)
- `cb_slots`: array of slot objects with:
  `id`, `type` (`'Lecturer'` | `'Counseling'`), `lecturerName`, `subject`, `date` (`YYYY-MM-DD`), `startTime` (`HH:MM`), `endTime` (`HH:MM`), `mode` (`'Online'` | `'Face-to-Face'`), `status` (`'Open'` | `'Booked'`), `room`, `meetingLink`
- `cb_requests`: array of request objects with:
  `id`, `slotId` (or `null` for custom requests), `custom`, `targetType` (`'Lecturer'` | `'Counselor'`), `lecturerName`, `studentId`, `studentName`, `date`, `startTime`, `endTime`, `mode`, `subject`, `topic` (or reason for custom request), `status` (`'Pending'` | `'Approved'` | `'Rejected'` | `'Canceled'`), `rejectionReason`, `cancelReason`, `createdAt`, `changeRequest` *(new optional field)*
  - **`changeRequest` schema** (attached when a student submits the **Edit** modal; original request and linked slot stay unchanged until reviewed):
    ```json
    "changeRequest": {
      "date": "YYYY-MM-DD",
      "startTime": "HH:MM",
      "endTime": "HH:MM",
      "mode": "Online | Face-to-Face",
      "reason": "string",
      "requestedAt": 1700000000000
    }
    ```
  - **Action needed for lecturer/counselor side:** Check for `r.changeRequest` to display pending reschedule requests. Approving applies the new values to the request and linked slot and clears `changeRequest`; rejecting discards `changeRequest` and keeps the original booking intact.
  - **Deletion of `Rejected` requests:** Students can permanently remove `Rejected` entries directly from `cb_requests` via `.fab-del` (`status !== 'Rejected'` entries cannot be deleted this way).
- `cb_updates`: array of notification objects for the student's **Updates** dropdown:
  `{ id, type, key, params, ts, read }`
  - `type`: `'Approved'` | `'Rejected'` | `'Canceled'` | `'Booked'` | `'Reminder'` | `'Reset'`
  - **Action needed for lecturer/counselor side:** When approving or rejecting a request, prepend an entry with `read: false` so the student's red badge appears and pulses automatically:
    - Approve: `{ id: 'u' + Date.now(), type: 'Approved', key: 'uApproved', params: { n: lecturerName, s: subject }, ts: Date.now(), read: false }`
    - Reject: `{ id: 'u' + Date.now(), type: 'Rejected', key: 'uRejected', params: { n: lecturerName, s: subject }, ts: Date.now(), read: false }`
  - **New student-side keys to support if rendering `cb_updates`:**
    - `uChange` (`type: 'Booked'`, `params: { n, s, d, h }`): `Change requested for {s} with {n}: {d}, {h}.` *(reuses `'Booked'` so unread badge logic stays compatible)*
    - `uRemoved` (`type: 'Reset'`, `params: { n, s }`): `Removed the rejected request with {n} ({s}).`
- `cb_reminders`: array of request IDs (strings) where the student toggled **Remind me** on. Automatically cleared when a request is canceled.
- `cb_session`: `{ userId }` (e.g., `{ userId: 'S1001' }`). Logging out removes this key and redirects to `index.html`.
- `cb_lang`: `'en'` | `'bm'`

### Key Functions & State Names
- **Storage helpers:** `read(key, fallback)`, `write(key, value)`, `getSlots()`, `getReqs()`, `getReminders()`, `getUpdates()`, `me()`, `myReqs()`, `slotById(id)`
- **Formatting & time helpers:** `ymd(date)`, `iso(dayOffset)`, `today()`, `fmtDate(ymdStr)`, `fmtStamp(timestamp)`, `toMin(hhmm)`, `fromMin(minutes)`, `sortSlots(a, b)`, `esc(str)`
- **Translation helpers:** `T.en`, `T.bm`, `t(key, params)`, `applyLang()`, `setLang(langCode)`, `rqChips`
- **Updates & reminders:** `addUpdate(type, key, params)`, `renderInfoMenu()`, `toggleInfoMenu(force)`, `toggleReminder(id, btn)`
- **Booking, request, popups & conflict logic:** `info(req)`, `clashFor(date, start, end)`, `openBooking(slotId)`, `submitBooking()`, `showBookedOkPopup(slot)`, `clearBookedTimer()`, `openReq()`, `submitReq()`, `showReqOkPopup(req)`, `popSlot()`, `onClose('failOv', popSlot)`, `liquidFrame()`, `flyLoop()`, `buildFracture`, `cancelRequest(reqId)`, `confirmBox(config)`, `toast(msg, isErr)`
- **Render & view state:** `state.tab` (`'slots'` | `'reqs'`), `state.view` (`{ slots: 'list' | 'card', reqs: 'list' | 'card' }`), `renderSide()`, `renderSlots()`, `renderReqs()`, `renderMain()`, `render()`

### Key DOM IDs, Classes & Data Attributes
- **Top bar & nav:** `#avatar`, `#uname`, `#uid`, `#logoutBtn`, `#resetBtn`, `[data-lang]`, `#tab-slots`, `#tab-reqs`, `#cSlots`, `#cReqs`
- **Updates menu:** `#infoWrap`, `#infoBtn`, `#infoBadge` (auto-pulses when unread > 0), `#infoMenu`, `#infoList`, `#markReadBtn`, `#clearInfoBtn`
- **Summary & lists:** `#vOpen`, `#vPending`, `#vApproved`, `#q`, `#showSlots`, `#slotList`, `#showReqs`, `#reqList`, `[data-view="list" | "card"]`
- **Modals & popups:**
  - Booking: `#bookOv`, `.head-mark`, `#topic`, `#sim`, `#bookSubmit`, `#bookedOkOv`, `#okG`, `#bookedOkInfo`, `#bookedOkClose` *(note: `#conflict` is legacy/unused)*
  - Conflict: `#failOv`
  - Custom Request: `#reqOv`, `#rqType`, `#rqDate`, `#rqTime`, `#rqMode`, `.lq-trail`, `#rqSubject`, `.reason-box`, `#rqReason`, `#rqSend`, `#reqOkOv`, `.plane3d`, `.flying`, `#reqOkInfo`, `#reqOkClose`
  - Confirmation: `#confOv`, `#confReasonWrap`, `#confReason`, `#confReasonErr`, `#confHoldHint`, `#confYes`, `#confNo`
- **Card actions:** `.radial`, `.fab-del`, `[data-arm]`, `[data-book]`, `[data-remind]`, `[data-cancel]`, `[data-copy]`

---

## 3. Paste This Prompt Into Your AI When Generating Your Design/Code
> "I am working on a team project for a Student Consultation Booking System alongside `student_2.html`. When generating my design or code, follow these exact conventions so my work integrates cleanly with the rest of the app:
> - Use `localStorage` keys `cb_users`, `cb_slots`, `cb_requests`, `cb_session`, `cb_lang`, `cb_reminders`, and `cb_updates` with their exact field names and casing (`Open`/`Booked`, `Pending`/`Approved`/`Rejected`/`Canceled`, `Online`/`Face-to-Face`, `Lecturer`/`Counselor` or `Counseling`).
> - Support the optional `changeRequest` object (`{ date, startTime, endTime, mode, reason, requestedAt }`) on `cb_requests`: leave the original request and linked slot untouched until reviewed, then apply values and clear `changeRequest` on approve, or discard `changeRequest` on reject.
> - When approving or rejecting a request, prepend a `cb_updates` entry with `read: false` using `key: 'uApproved'` or `key: 'uRejected'` and `params: { n: lecturerName, s: subject }` so the student's unread badge updates automatically. Also support rendering `uChange` (`type: 'Booked'`, `params: { n, s, d, h }`) and `uRemoved` (`type: 'Reset'`, `params: { n, s }`).
> - Match the light-blue, navy, and gold frosted glassmorphism theme, support both English (`en`) and Bahasa Melayu (`bm`) via `cb_lang`, and include `prefers-reduced-motion` fallbacks for any animations.
> - Keep all DOM IDs, data attributes, and JS helper names consistent with `student_2.html`, and never remove or rename existing `localStorage` keys."
