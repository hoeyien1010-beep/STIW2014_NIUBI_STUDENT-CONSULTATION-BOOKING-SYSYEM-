# Student Consultation Booking – Design & Code Handoff (`student.html`)

## 1. Quick Summary for Teammates
`student.html` is a standalone HTML/CSS/JS student dashboard for browsing open lecturer & counseling consultation slots, booking slots, requesting custom slots, setting reminders, checking activity updates, and tracking/canceling requests.
- **Data storage:** Everything runs in the browser via `localStorage` (`cb_users`, `cb_slots`, `cb_requests`, `cb_session`, `cb_lang`, `cb_reminders`, `cb_updates`).
- **Languages supported:** English (`en`) and Bahasa Melayu (`bm`) via the `T` dictionary and `t(key, params)` helper.
- **View modes:** Available Slots and My Requests support both **List** and **Card** layouts (`state.view.slots` and `state.view.reqs`).
- **Key interactions:**
  - **Remind me** bell button (with wiggle + gold bling animation) on Pending & Approved requests.
  - **Updates** origin-aware dropdown menu below **Reset Demo Data**, with an auto-pulsing red unread badge.
  - **Hold-to-confirm (2s)** cancellation on Pending & Approved requests (with a **required cancellation reason** for Approved bookings).
  - **Pulse-to-confirm** buttons with animated confirmation popups (**Booking Verified** with a 3s edge-stroke Close countdown, and **Request Sent** with a light-blue send icon).

## 2. Exact Names & Contracts to Keep Consistent
If you create another page (like lecturer/counselor/admin/login) or redesign parts of the UI, keep these exact names so everything connects cleanly:

### Storage Keys (`K`)
- `cb_users`: array of `{ id, name, role }` (e.g., `S1001`, `Aisyah Rahman`, `student`)
- `cb_slots`: array of slot objects with:
  `id`, `type` (`'Lecturer'` | `'Counseling'`), `lecturerName`, `subject`, `date` (`YYYY-MM-DD`), `startTime` (`HH:MM`), `endTime` (`HH:MM`), `mode` (`'Online'` | `'Face-to-Face'`), `status` (`'Open'` | `'Booked'`), `room`, `meetingLink`
- `cb_requests`: array of request objects with:
  `id`, `slotId` (or `null` for custom requests), `custom`, `targetType` (`'Lecturer'` | `'Counselor'`), `lecturerName`, `studentId`, `studentName`, `date`, `startTime`, `endTime`, `mode`, `subject`, `topic` (or reason for custom request), `status` (`'Pending'` | `'Approved'` | `'Rejected'` | `'Canceled'`), `rejectionReason`, `cancelReason` *(new — saved when a student cancels an Approved booking)*, `createdAt`
- `cb_updates` *(new)*: array of notification objects for the student's **Updates** dropdown:
  `{ id, type, key, params, ts, read }`
  - `type`: `'Approved'` | `'Rejected'` | `'Canceled'` | `'Booked'` | `'Reminder'`
  - **Action needed for lecturer/counselor side:** When approving or rejecting a request, prepend an entry with `read: false` so the student's red badge appears and pulses automatically:
    - Approve: `{ id: 'u' + Date.now(), type: 'Approved', key: 'uApproved', params: { n: lecturerName, s: subject }, ts: Date.now(), read: false }`
    - Reject: `{ id: 'u' + Date.now(), type: 'Rejected', key: 'uRejected', params: { n: lecturerName, s: subject }, ts: Date.now(), read: false }`
- `cb_reminders` *(new)*: array of request IDs (strings) where the student toggled **Remind me** on. Student-side only.
- `cb_session`: `{ userId }` (e.g., `{ userId: 'S1001' }`). Logging out removes this key and redirects to `index.html`.
- `cb_lang`: `'en'` | `'bm'`

### Key Functions & State Names
- **Storage helpers:** `read(key, fallback)`, `write(key, value)`, `getSlots()`, `getReqs()`, `getReminders()`, `getUpdates()`, `me()`, `myReqs()`, `slotById(id)`
- **Formatting & time helpers:** `ymd(date)`, `iso(dayOffset)`, `today()`, `fmtDate(ymdStr)`, `fmtStamp(timestamp)`, `toMin(hhmm)`, `fromMin(minutes)`, `sortSlots(a, b)`, `esc(str)`
- **Translation helpers:** `T.en`, `T.bm`, `t(key, params)`, `applyLang()`, `setLang(langCode)`
- **Updates & reminders:** `addUpdate(type, key, params)`, `renderInfoMenu()`, `toggleInfoMenu(force)`, `toggleReminder(id, btn)`
- **Booking, request, popups & conflict logic:** `info(req)`, `clashFor(date, start, end)`, `openBooking(slotId)`, `submitBooking()`, `showBookedOkPopup(slot)`, `clearBookedTimer()`, `openReq()`, `submitReq()`, `showReqOkPopup(req)`, `cancelRequest(reqId)`, `confirmBox(config)`, `stopHold(btn, label)`, `toast(msg, isErr)`
- **Render & view state:** `state.tab` (`'slots'` | `'reqs'`), `state.view` (`{ slots: 'list' | 'card', reqs: 'list' | 'card' }`), `renderSide()`, `renderSlots()`, `renderReqs()`, `renderMain()`, `render()`

### Key DOM IDs & Data Attributes
- **Top bar & nav:** `#avatar`, `#uname`, `#uid`, `#logoutBtn`, `#resetBtn`, `[data-lang]`, `#tab-slots`, `#tab-reqs`, `#cSlots`, `#cReqs`
- **Updates menu:** `#infoWrap`, `#infoBtn`, `#infoBadge` (auto-pulses when unread > 0), `#infoMenu`, `#infoList`, `#markReadBtn`, `#clearInfoBtn`
- **Summary & lists:** `#vOpen`, `#vPending`, `#vApproved`, `#q`, `#showSlots`, `#slotList`, `#showReqs`, `#reqList`, `[data-view="list" | "card"]`
- **Modals & actions:** `#bookOv`, `#topic`, `#sim`, `#bookSubmit`, `#bookedOkOv`, `#bookedOkInfo`, `#bookedOkClose`, `#reqOv`, `#rqType`, `#rqDate`, `#rqTime`, `#rqMode`, `#rqSubject`, `#rqReason`, `#rqSend`, `#reqOkOv`, `#reqOkInfo`, `#confOv`, `#confReasonWrap`, `#confReason`, `#confReasonErr`, `#confHoldHint`, `#confYes`, `#confNo`, `[data-book]`, `[data-remind]`, `[data-cancel]`, `[data-copy]`

---

## 3. Paste This Prompt Into Your AI When Generating Your Design/Code
> "I am working on a team project for a Student Consultation Booking System alongside `student.html`. When generating my design or code, follow these exact conventions so my work
