# Student Consultation Booking – Design & Code Handoff (`student.html`)

## 1. Quick Summary for Teammates
`student.html` is a standalone HTML/CSS/JS student dashboard for browsing open lecturer & counseling consultation slots, booking slots, requesting custom slots, and tracking/canceling requests.
- **Data storage:** Everything runs in the browser via `localStorage` (`cb_users`, `cb_slots`, `cb_requests`, `cb_session`, `cb_lang`).
- **Languages supported:** English (`en`) and Bahasa Melayu (`bm`) via the `T` dictionary and `t(key, params)` helper.
- **View modes:** Available Slots and My Requests support both **List** and **Card** layouts (`state.view.slots` and `state.view.reqs`).

## 2. Exact Names & Contracts to Keep Consistent
If you create another page (like lecturer/counselor/admin/login) or redesign parts of the UI, keep these exact names so everything connects cleanly:

### Storage Keys (`K`)
- `cb_users`: array of `{ id, name, role }` (e.g., `S1001`, `Aisyah Rahman`, `student`)
- `cb_slots`: array of slot objects with:
  `id`, `type` (`'Lecturer'` | `'Counseling'`), `lecturerName`, `subject`, `date` (`YYYY-MM-DD`), `startTime` (`HH:MM`), `endTime` (`HH:MM`), `mode` (`'Online'` | `'Face-to-Face'`), `status` (`'Open'` | `'Booked'`), `room`, `meetingLink`
- `cb_requests`: array of request objects with:
  `id`, `slotId` (or `null` for custom requests), `custom`, `targetType` (`'Lecturer'` | `'Counselor'`), `lecturerName`, `studentId`, `studentName`, `date`, `startTime`, `endTime`, `mode`, `subject`, `topic` (or reason for custom request), `status` (`'Pending'` | `'Approved'` | `'Rejected'` | `'Canceled'`), `rejectionReason`, `createdAt`
- `cb_session`: `{ userId }` (e.g., `{ userId: 'S1001' }`)
- `cb_lang`: `'en'` | `'bm'`

### Key Functions & State Names
- **Storage helpers:** `read(key, fallback)`, `write(key, value)`, `getSlots()`, `getReqs()`, `me()`, `myReqs()`, `slotById(id)`
- **Formatting & time helpers:** `ymd(date)`, `iso(dayOffset)`, `today()`, `fmtDate(ymdStr)`, `fmtStamp(timestamp)`, `toMin(hhmm)`, `fromMin(minutes)`, `sortSlots(a, b)`, `esc(str)`
- **Translation helpers:** `T.en`, `T.bm`, `t(key, params)`, `applyLang()`, `setLang(langCode)`
- **Booking, request & conflict logic:** `info(req)`, `clashFor(date, start, end)`, `openBooking(slotId)`, `submitBooking()`, `openReq()`, `submitReq()`, `cancelRequest(reqId)`, `confirmBox(config)`, `toast(msg, isErr)`
- **Render & view state:** `state.tab` (`'slots'` | `'reqs'`), `state.view` (`{ slots: 'list' | 'card', reqs: 'list' | 'card' }`), `renderSide()`, `renderSlots()`, `renderReqs()`, `renderMain()`, `render()`

### Key DOM IDs & Data Attributes
- **Top bar & nav:** `#avatar`, `#uname`, `#uid`, `#logoutBtn`, `#resetBtn`, `[data-lang]`, `#tab-slots`, `#tab-reqs`, `#cSlots`, `#cReqs`
- **Summary & lists:** `#vOpen`, `#vPending`, `#vApproved`, `#q`, `#showSlots`, `#slotList`, `#showReqs`, `#reqList`, `[data-view="list" | "card"]`
- **Modals & actions:** `#bookOv`, `#topic`, `#sim`, `#bookSubmit`, `#reqOv`, `#rqType`, `#rqDate`, `#rqTime`, `#rqMode`, `#rqSubject`, `#rqReason`, `#rqSend`, `#confOv`, `[data-book]`, `[data-cancel]`, `[data-copy]`

---

## 3. Paste This Prompt Into Your AI When Generating Your Design/Code
> "I am working on a team project for a Student Consultation Booking System alongside `student.html`. When generating my design or code, follow these exact conventions so my work integrates seamlessly:
> 1. Use `localStorage` with keys `cb_users`, `cb_slots`, `cb_requests`, `cb_session`, and `cb_lang`.
> 2. Keep slot/request fields and statuses aligned: slot `status` uses `'Open'` / `'Booked'`, `mode` uses `'Online'` / `'Face-to-Face'`, and request `status` uses `'Pending'` / `'Approved'` / `'Rejected'` / `'Canceled'`.
> 3. Reuse or match the helper/function names where relevant (`read`, `write`, `getSlots`, `getReqs`, `me`, `myReqs`, `slotById`, `t`, `fmtDate`, `fmtStamp`, `clashFor`, `toast`, `confirmBox`) and support both `'en'` and `'bm'` labels if UI text is included.
> 4. Preserve existing features and layout/view options (including List and Card views and the top header controls) unless I explicitly ask to change them.
> Here is what I want you to design/build next: [DESCRIBE YOUR PAGE OR FEATURE HERE]"
