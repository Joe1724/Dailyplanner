<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daily Planner</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media print {
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .calendar-container, .no-print { display: none !important; }
            #modal-root { display: block !important; position: static !important; box-shadow: none !important; inset: auto !important; }
        }
    </style>
</head>
<body class="antialiased text-gray-900 bg-gray-100 dark:bg-gray-900 dark:text-gray-100">
    <div class="container p-4 mx-auto" x-data="dailyPlanner()" x-init="init()" @keydown.window.escape="closeModal()">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-3xl font-bold">Daily Planner</h1>
            <div class="flex items-center gap-2">
                <button @click="toggleTheme()" class="px-3 py-2 text-sm font-semibold text-gray-800 bg-gray-200 rounded-md dark:bg-gray-700 dark:text-gray-200">
                    Theme: <span x-text="theme === 'light' ? 'Light' : 'Dark'"></span>
                    </button>
                </div>
            </div>

        <!-- Calendar Controls -->
        <div class="flex items-center justify-between mb-4 calendar-container">
            <div class="flex items-center gap-2">
                <button @click="prevMonth()" class="px-3 py-2 text-white bg-blue-600 rounded hover:bg-blue-700">Prev</button>
                <button @click="goToToday()" class="px-3 py-2 text-white bg-gray-700 rounded hover:bg-gray-800">Today</button>
                <button @click="nextMonth()" class="px-3 py-2 text-white bg-blue-600 rounded hover:bg-blue-700">Next</button>
            </div>
            <div class="text-xl font-semibold" x-text="monthLabel"></div>
        </div>

        <!-- Weekday Headers -->
        <div class="grid grid-cols-7 gap-2 mb-2 text-sm font-semibold text-center text-gray-600 dark:text-gray-300">
            <div>Sun</div>
            <div>Mon</div>
            <div>Tue</div>
            <div>Wed</div>
            <div>Thu</div>
            <div>Fri</div>
            <div>Sat</div>
        </div>

        <!-- Calendar Grid -->
        <div class="grid grid-cols-7 gap-2 calendar-container">
            <template x-for="day in calendarDays" :key="day.dateStr">
                <div @click="openDay(day.dateStr)"
                     class="p-2 rounded min-h-[100px] flex flex-col gap-1 cursor-pointer border border-gray-200 dark:border-gray-700 hover:bg-blue-50 dark:hover:bg-gray-800"
                     :class="{
                        'opacity-50': !day.isCurrentMonth,
                        'ring-2 ring-blue-500': day.isToday,
                        'border-l-4 border-l-blue-500': day.preview && day.preview.hasData && day.isCurrentMonth
                     }">
                    <div class="flex items-center justify-between">
                        <span class="text-sm" x-text="day.dayNumber"></span>
                        <div class="flex items-center gap-1">
                            <template x-if="day.preview && day.preview.tasksCount > 0">
                                <span class="px-1.5 py-0.5 text-[10px] rounded bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-200" x-text="day.preview.tasksCount + ' tasks'"></span>
                            </template>
                            <span class="text-xs px-2 py-0.5 rounded-full" :class="day.isToday ? 'bg-blue-600 text-white' : 'bg-gray-200 dark:bg-gray-700'">
                                <span x-text="day.isToday ? 'Today' : ''"></span>
                            </span>
                        </div>
                    </div>
                    <div class="mt-1 space-y-0.5">
                        <template x-if="day.preview && day.preview.schedules.length">
                            <div class="space-y-0.5">
                                <template x-for="(line, idx) in day.preview.schedules" :key="idx">
                                    <div class="px-1 text-xs text-blue-800 truncate bg-blue-100 rounded dark:bg-blue-900/40 dark:text-blue-200" x-text="line"></div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>

        <!-- Modal -->
        <div x-show="modalOpen" x-transition class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/50 no-print" @click="closeModal()"></div>
            <div id="modal-root" class="relative w-full max-w-5xl max-h-[90vh] overflow-y-auto p-6 bg-white rounded-lg shadow-xl dark:bg-gray-800">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-3">
                        <h2 class="text-2xl font-semibold" x-text="currentDateDisplay"></h2>
                        <input type="date" x-model="selectedDate" @change="loadDataForSelectedDate(); updateCurrentMonthFromSelected();" class="p-2 text-gray-900 border border-gray-300 rounded-md dark:border-gray-700 bg-gray-50 dark:bg-gray-900 dark:text-gray-100">
                    </div>
                    <div class="flex items-center gap-2">
                        <button @click="suggestTimeSlots()" :disabled="readOnly" class="px-3 py-2 text-white bg-indigo-600 rounded hover:bg-indigo-700 disabled:opacity-50">Suggest Slots</button>
                        <button @click="exportToPDF()" class="px-3 py-2 text-white rounded bg-emerald-600 hover:bg-emerald-700">Export PDF</button>
                        <button @click="sharePlan()" class="px-3 py-2 text-white bg-teal-600 rounded hover:bg-teal-700">Share Link</button>
                        <button @click="resetDayData()" class="px-3 py-2 text-white bg-red-600 rounded hover:bg-red-700">Clear Day</button>
                        <button @click="closeModal()" class="px-3 py-2 text-white bg-gray-700 rounded hover:bg-gray-800">Close</button>
                </div>
            </div>

                <template x-if="shareUrl">
                    <div class="p-3 mb-4 text-teal-900 border border-teal-200 rounded bg-teal-50 dark:bg-teal-900/30 dark:text-teal-200 dark:border-teal-800">
                        <div class="flex items-center gap-2">
                            <input type="text" x-model="shareUrl" readonly class="flex-1 p-2 text-gray-900 bg-white border border-gray-300 rounded-md dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
                            <button @click="copyShareUrl()" class="px-3 py-2 text-white bg-teal-600 rounded hover:bg-teal-700">Copy</button>
                            <button @click="shareUrl = ''" class="px-3 py-2 text-teal-700 bg-teal-100 rounded hover:bg-teal-200 dark:bg-teal-800 dark:text-teal-100">Hide</button>
                        </div>
                    </div>
                </template>

                <div :class="readOnly ? 'pointer-events-none opacity-95' : ''" class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <!-- Schedule -->
                    <div class="p-4 rounded bg-gray-50 dark:bg-gray-900">
                        <h3 class="mb-3 text-xl font-semibold">Schedule</h3>
                        <div class="space-y-2">
                            <template x-for="schedule in schedules" :key="schedule.id">
                                <div class="flex items-center gap-2">
                                    <input type="text"
                                           x-model="schedule.time"
                                           :disabled="readOnly || !schedule.editing"
                                           @input="schedule.time = sanitizeTimeDuringInput(schedule.time); saveData()"
                                           @blur="schedule.time = normalizeTimeForStorage(schedule.time); saveData()"
                                           class="p-2 text-gray-900 bg-white border border-gray-300 rounded-md w-28 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100"
                                           inputmode="text"
                                           pattern="^(0?[1-9]|1[0-2]):?[0-5][0-9]\s?(am|pm)$"
                                           placeholder="hh:mm am">
                                    <input type="text" x-model="schedule.event" :disabled="readOnly || !schedule.editing" @input="saveData()" class="flex-1 p-2 text-gray-900 bg-white border border-gray-300 rounded-md dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" placeholder="Event or note">
                                    <button x-show="!schedule.editing && !readOnly" @click="editSchedule(schedule.id)" class="px-2 py-1 text-white bg-yellow-500 rounded hover:bg-yellow-600">Edit</button>
                                    <button x-show="schedule.editing && !readOnly" @click="saveSchedule(schedule.id)" class="px-2 py-1 text-white bg-green-600 rounded hover:bg-green-700">Save</button>
                                    <button x-show="!readOnly" @click="deleteSchedule(schedule.id)" class="px-2 py-1 text-white bg-red-600 rounded hover:bg-red-700">X</button>
                                </div>
                            </template>
                            <button x-show="!readOnly" @click="addSchedule()" class="px-3 py-2 mt-2 text-white bg-blue-600 rounded hover:bg-blue-700">Add Schedule</button>
                        </div>
                    </div>

                    <!-- To-Do List -->
                    <div class="p-4 rounded bg-gray-50 dark:bg-gray-900">
                        <h3 class="mb-3 text-xl font-semibold">To-Do List</h3>
                <div class="space-y-2">
                    <template x-for="(task, index) in tasks" :key="index">
                                <div class="flex items-center gap-2">
                            <input type="checkbox" x-model="task.completed" @change="saveData()" class="w-5 h-5 text-blue-600 form-checkbox">
                                    <input type="text" x-model="task.description" @input="saveData()" class="flex-1 p-2 text-gray-900 bg-white border border-gray-300 rounded-md dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" :class="{ 'line-through': task.completed }" placeholder="Task description">
                                    <select x-model="task.priority" @change="saveData()" class="p-2 text-gray-900 bg-white border border-gray-300 rounded-md dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
                                <option value="Low">Low</option>
                                <option value="Medium">Medium</option>
                                <option value="High">High</option>
                            </select>
                                    <input type="text"
                                           x-model="task.deadline"
                                           :disabled="readOnly"
                                           @input="task.deadline = sanitizeTimeDuringInput(task.deadline); saveData()"
                                           @blur="task.deadline = normalizeTimeForStorage(task.deadline); saveData()"
                                           class="w-32 p-2 text-gray-900 bg-white border border-gray-300 rounded-md dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100"
                                           inputmode="text"
                                           pattern="^(0?[1-9]|1[0-2]):?[0-5][0-9]\s?(am|pm)$"
                                           placeholder="hh:mm am">
                                    <button @click="deleteTask(index)" class="px-2 py-1 text-white bg-red-600 rounded hover:bg-red-700">X</button>
                        </div>
                    </template>
                            <button @click="addTask()" class="px-3 py-2 mt-2 text-white bg-blue-600 rounded hover:bg-blue-700">Add Task</button>
                </div>
            </div>

            <!-- Goals / Priorities -->
                    <div class="p-4 rounded bg-gray-50 dark:bg-gray-900">
                        <h3 class="mb-3 text-xl font-semibold">Goals / Priorities</h3>
                <div class="space-y-2">
                    <p class="font-medium">Top 3 Goals:</p>
                    <template x-for="(goal, index) in topGoals" :key="index">
                                <input type="text" x-model="topGoals[index]" @input="saveData()" class="w-full p-2 text-gray-900 bg-white border border-gray-300 rounded-md dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" :placeholder="'Goal ' + (index + 1)">
                    </template>
                    <p class="mt-4 font-medium">Urgent/Focus Tasks:</p>
                            <textarea x-model="urgentTasks" @input="saveData()" class="w-full h-24 p-2 text-gray-900 bg-white border border-gray-300 rounded-md dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" placeholder="List urgent tasks or areas of focus"></textarea>
                </div>
            </div>

                    <!-- Notes -->
                    <div class="p-4 rounded bg-gray-50 dark:bg-gray-900">
                        <h3 class="mb-3 text-xl font-semibold">Notes</h3>
                        <textarea x-model="dailyNotes" @input="saveData()" class="w-full h-40 p-2 text-gray-900 bg-white border border-gray-300 rounded-md dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" placeholder="Write down your thoughts, notes, or reminders for the day..."></textarea>
            </div>

            <!-- Meal Planner -->
                    <div class="p-4 rounded bg-gray-50 dark:bg-gray-900">
                        <h3 class="mb-3 text-xl font-semibold">Meal Planner</h3>
                <div class="space-y-2">
                    <p class="font-medium">Breakfast:</p>
                            <input type="text" x-model="meals.breakfast" @input="saveData()" class="w-full p-2 text-gray-900 bg-white border border-gray-300 rounded-md dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" placeholder="What's for breakfast?">
                    <p class="mt-4 font-medium">Lunch:</p>
                            <input type="text" x-model="meals.lunch" @input="saveData()" class="w-full p-2 text-gray-900 bg-white border border-gray-300 rounded-md dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" placeholder="What's for lunch?">
                    <p class="mt-4 font-medium">Dinner:</p>
                            <input type="text" x-model="meals.dinner" @input="saveData()" class="w-full p-2 text-gray-900 bg-white border border-gray-300 rounded-md dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" placeholder="What's for dinner?">
                    <p class="mt-4 font-medium">Snacks:</p>
                            <textarea x-model="meals.snacks" @input="saveData()" class="w-full h-24 p-2 text-gray-900 bg-white border border-gray-300 rounded-md dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" placeholder="Any snacks?"></textarea>
                </div>
            </div>

            <!-- Exercise Log -->
                    <div class="p-4 rounded bg-gray-50 dark:bg-gray-900">
                        <h3 class="mb-3 text-xl font-semibold">Exercise Logs</h3>
                <div class="space-y-2">
                    <template x-for="(exercise, index) in exercises" :key="index">
                                <div class="flex items-center gap-2">
                                    <input type="text" x-model="exercise.type" @input="saveData()" class="w-1/3 p-2 text-gray-900 bg-white border border-gray-300 rounded-md dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" placeholder="Type (e.g., Run, Yoga)">
                                    <input type="text" x-model="exercise.duration" @input="saveData()" class="w-1/3 p-2 text-gray-900 bg-white border border-gray-300 rounded-md dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" placeholder="Duration (e.g., 30 min)">
                                    <input type="text" x-model="exercise.notes" @input="saveData()" class="flex-1 p-2 text-gray-900 bg-white border border-gray-300 rounded-md dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" placeholder="Notes">
                                    <button @click="deleteExercise(index)" class="px-2 py-1 text-white bg-red-600 rounded hover:bg-red-700">X</button>
                        </div>
                    </template>
                            <button @click="addExercise()" class="px-3 py-2 mt-2 text-white bg-purple-600 rounded hover:bg-purple-700">Add Exercise</button>
                </div>
            </div>

            <!-- Reflection / Gratitude -->
                    <div class="p-4 rounded bg-gray-50 dark:bg-gray-900">
                        <h3 class="mb-3 text-xl font-semibold">Reflection / Gratitude</h3>
                <p class="font-medium">What went well today?</p>
                        <textarea x-model="reflection.wentWell" @input="saveData()" class="w-full h-24 p-2 mb-4 text-gray-900 bg-white border border-gray-300 rounded-md dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" placeholder="Things that went well..."></textarea>
                <p class="font-medium">What are you thankful for?</p>
                        <textarea x-model="reflection.thankfulFor" @input="saveData()" class="w-full h-24 p-2 text-gray-900 bg-white border border-gray-300 rounded-md dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" placeholder="Things you are thankful for..."></textarea>
            </div>

                    <!-- Water Intake -->
                    <div class="p-4 rounded bg-gray-50 dark:bg-gray-900">
                        <h3 class="mb-3 text-xl font-semibold">Water Intake</h3>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="i in 8" :key="i">
                                <button @click="toggleWater(i)" :class="{'bg-blue-600 text-white': waterIntake >= i, 'bg-gray-300 dark:bg-gray-700 text-gray-900 dark:text-gray-100': waterIntake < i}" class="flex items-center justify-center w-10 h-10 text-sm font-bold rounded-full">
                                    <span x-text="i"></span>
                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function dailyPlanner() {
            return {
                // Calendar state
                currentYear: null,
                currentMonth: null, // 0-11
                monthLabel: '',
                calendarDays: [],
                modalOpen: false,
                readOnly: false,
                shareUrl: '',
                suggestedSlots: [],

                // Day-specific state
                selectedDate: '',
                currentDateDisplay: '',
                schedules: [],
                tasks: [],
                topGoals: ['', '', ''],
                urgentTasks: '',
                dailyNotes: '',
                meals: { breakfast: '', lunch: '', dinner: '', snacks: '' },
                waterIntake: 0,
                exercises: [],
                reflection: { wentWell: '', thankfulFor: '' },
                // Retain but unused in UI for now
                habits: [],
                mood: '',

                theme: 'light',
                timeOptions: [],

                init() {
                    this.theme = localStorage.getItem('theme') || 'light';
                    document.documentElement.classList.toggle('dark', this.theme === 'dark');

                    const today = new Date();
                    this.currentYear = today.getFullYear();
                    this.currentMonth = today.getMonth();
                    this.selectedDate = today.toISOString().slice(0, 10);
                    this.updateCurrentDateDisplay();
                    this.generateCalendar();
                    this.loadDataForSelectedDate();

                    // Build time options (every 30 minutes)
                    this.timeOptions = (() => {
                        const out = [];
                        for (let h = 0; h < 24; h++) {
                            for (let m = 0; m < 60; m += 30) {
                                const hh = String(h).padStart(2, '0');
                                const mm = String(m).padStart(2, '0');
                                out.push(`${hh}:${mm}`);
                            }
                        }
                        return out;
                    })();

                    // If opened via shared link, load shared data read-only
                    const params = new URLSearchParams(window.location.search);
                    const shared = params.get('plan');
                    if (shared) {
                        try {
                            const decoded = JSON.parse(decodeURIComponent(escape(atob(shared))));
                            if (decoded && decoded.date && decoded.data) {
                                this.readOnly = true;
                                this.selectedDate = decoded.date;
                                this.applyLoadedData(decoded.data);
                                this.modalOpen = true;
                            }
                        } catch (e) {
                            console.warn('Invalid shared plan');
                        }
                    }

                    window.addEventListener('storage', (event) => {
                        if (event.key === 'theme') {
                            this.theme = event.newValue;
                            document.documentElement.classList.toggle('dark', this.theme === 'dark');
                        }
                    });
                },

                // Calendar helpers
                updateMonthLabel() {
                    const d = new Date(this.currentYear, this.currentMonth, 1);
                    this.monthLabel = d.toLocaleString(undefined, { month: 'long', year: 'numeric' });
                },
                daysInMonth(year, month) {
                    return new Date(year, month + 1, 0).getDate();
                },
                formatDateISO(year, month, day) {
                    const m = (month + 1).toString().padStart(2, '0');
                    const d = day.toString().padStart(2, '0');
                    return `${year}-${m}-${d}`;
                },
                generateCalendar() {
                    const firstOfMonth = new Date(this.currentYear, this.currentMonth, 1);
                    const startWeekday = firstOfMonth.getDay(); // 0=Sun
                    const numDays = this.daysInMonth(this.currentYear, this.currentMonth);
                    const prevMonthDays = this.daysInMonth(this.currentYear, this.currentMonth - 1);

                    const days = [];
                    // Leading days from previous month
                    for (let i = startWeekday - 1; i >= 0; i--) {
                        const dayNumber = prevMonthDays - i;
                        const date = new Date(this.currentYear, this.currentMonth - 1, dayNumber);
                        days.push({
                            dateStr: this.formatDateISO(date.getFullYear(), date.getMonth(), date.getDate()),
                            dayNumber,
                            isCurrentMonth: false,
                            isToday: this.isToday(date)
                        });
                    }
                    // Current month days
                    for (let day = 1; day <= numDays; day++) {
                        const date = new Date(this.currentYear, this.currentMonth, day);
                        days.push({
                            dateStr: this.formatDateISO(this.currentYear, this.currentMonth, day),
                            dayNumber: day,
                            isCurrentMonth: true,
                            isToday: this.isToday(date)
                        });
                    }
                    // Trailing days for next month to fill grid to 42 cells
                    const total = days.length;
                    const remainder = total % 7 === 0 ? 0 : 7 - (total % 7);
                    for (let i = 1; i <= remainder; i++) {
                        const date = new Date(this.currentYear, this.currentMonth + 1, i);
                        days.push({
                            dateStr: this.formatDateISO(date.getFullYear(), date.getMonth(), date.getDate()),
                            dayNumber: i,
                            isCurrentMonth: false,
                            isToday: this.isToday(date)
                        });
                    }
                    this.calendarDays = days;
                    this.updateMonthLabel();
                    this.refreshCalendarPreviews();
                },
                isToday(date) {
                    const t = new Date();
                    return date.getFullYear() === t.getFullYear() && date.getMonth() === t.getMonth() && date.getDate() === t.getDate();
                },
                prevMonth() {
                    if (this.currentMonth === 0) {
                        this.currentMonth = 11;
                        this.currentYear -= 1;
                    } else {
                        this.currentMonth -= 1;
                    }
                    this.generateCalendar();
                },
                nextMonth() {
                    if (this.currentMonth === 11) {
                        this.currentMonth = 0;
                        this.currentYear += 1;
                    } else {
                        this.currentMonth += 1;
                    }
                    this.generateCalendar();
                },
                goToToday() {
                    const today = new Date();
                    this.currentYear = today.getFullYear();
                    this.currentMonth = today.getMonth();
                    this.generateCalendar();
                },
                updateCurrentMonthFromSelected() {
                    const d = new Date(this.selectedDate);
                    this.currentYear = d.getFullYear();
                    this.currentMonth = d.getMonth();
                    this.generateCalendar();
                },

                // Modal controls
                openDay(dateStr) {
                    this.selectedDate = dateStr;
                    this.updateCurrentDateDisplay();
                    this.loadDataForSelectedDate();
                    this.modalOpen = true;
                },
                closeModal() {
                    this.modalOpen = false;
                },

                // Day data helpers
                updateCurrentDateDisplay() {
                    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
                    this.currentDateDisplay = new Date(this.selectedDate).toLocaleDateString(undefined, options);
                },
                getStorageKey() {
                    return `plannerData-${this.selectedDate}`;
                },
                getStorageKeyFor(dateStr) {
                    return `plannerData-${dateStr}`;
                },
                buildPreviewForDate(dateStr) {
                    const raw = localStorage.getItem(this.getStorageKeyFor(dateStr));
                    if (!raw) return { hasData: false, schedules: [], tasksCount: 0 };
                    let data;
                    try { data = JSON.parse(raw); } catch { return { hasData: false, schedules: [], tasksCount: 0 }; }
                    const schedules = Array.isArray(data.schedules) ? data.schedules : [];
                    const tasks = Array.isArray(data.tasks) ? data.tasks : [];
                    // Build up to two schedule lines, prefer those with time
                    const sorted = [...schedules].sort((a, b) => (a.time || '').localeCompare(b.time || ''));
                    const lines = sorted
                        .map(s => `${(s.time || '').trim()} ${(s.event || '').trim()}`.trim())
                        .filter(s => s.length > 0)
                        .slice(0, 2);
                    return {
                        hasData: schedules.length > 0,
                        schedules: lines,
                        tasksCount: tasks.length,
                    };
                },
                refreshCalendarPreviews() {
                    this.calendarDays = this.calendarDays.map(day => ({
                        ...day,
                        preview: this.buildPreviewForDate(day.dateStr)
                    }));
                },
                loadDataForSelectedDate() {
                    this.updateCurrentDateDisplay();
                    const storedData = localStorage.getItem(this.getStorageKey());
                    if (storedData) {
                        const data = JSON.parse(storedData);
                        this.applyLoadedData(data);
                    } else {
                        this.schedules = [];
                        this.tasks = [];
                        this.topGoals = ['', '', ''];
                        this.urgentTasks = '';
                        this.dailyNotes = '';
                        this.habits = [];
                        this.mood = '';
                        this.meals = { breakfast: '', lunch: '', dinner: '', snacks: '' };
                        this.waterIntake = 0;
                        this.exercises = [];
                        this.reflection = { wentWell: '', thankfulFor: '' };
                    }
                },
                applyLoadedData(data) {
                    this.schedules = data.schedules || [];
                    this.tasks = data.tasks || [];
                    this.topGoals = data.topGoals || ['', '', ''];
                    this.urgentTasks = data.urgentTasks || '';
                    this.dailyNotes = data.dailyNotes || '';
                    this.habits = data.habits || [];
                    this.mood = data.mood || '';
                    this.meals = data.meals || { breakfast: '', lunch: '', dinner: '', snacks: '' };
                    this.waterIntake = data.waterIntake || 0;
                    this.exercises = data.exercises || [];
                    this.reflection = data.reflection || { wentWell: '', thankfulFor: '' };
                },
                saveData() {
                    const dataToStore = {
                        schedules: this.schedules,
                        tasks: this.tasks,
                        topGoals: this.topGoals,
                        urgentTasks: this.urgentTasks,
                        dailyNotes: this.dailyNotes,
                        habits: this.habits,
                        mood: this.mood,
                        meals: this.meals,
                        waterIntake: this.waterIntake,
                        exercises: this.exercises,
                        reflection: this.reflection,
                    };
                    localStorage.setItem(this.getStorageKey(), JSON.stringify(dataToStore));
                    this.refreshCalendarPreviews();
                },
                sharePlan() {
                    const payload = {
                        date: this.selectedDate,
                        data: {
                            schedules: this.schedules,
                            tasks: this.tasks,
                            topGoals: this.topGoals,
                            urgentTasks: this.urgentTasks,
                            dailyNotes: this.dailyNotes,
                            meals: this.meals,
                            waterIntake: this.waterIntake,
                            exercises: this.exercises,
                            reflection: this.reflection,
                        }
                    };
                    const json = JSON.stringify(payload);
                    const b64 = btoa(unescape(encodeURIComponent(json)));
                    const url = `${location.origin}${location.pathname}?plan=${b64}`;
                    this.shareUrl = url;
                },
                copyShareUrl() {
                    if (!this.shareUrl) return;
                    navigator.clipboard?.writeText(this.shareUrl);
                },
                exportToPDF() {
                    window.print();
                },
                suggestTimeSlots() {
                    // Naive suggestion: find open 30-min blocks between 08:00-18:00 not covered by schedules
                    const parseTime = (t) => {
                        // Accept formats like 9:30 am / 12:05 pm
                        if (!t) return null;
                        const m = t.trim().toLowerCase().match(/^(\d{1,2})[:]?([0-5]\d)\s*(am|pm)$/);
                        if (!m) return null;
                        let hh = parseInt(m[1], 10);
                        const mm = parseInt(m[2], 10);
                        const mer = m[3];
                        if (mer === 'pm' && hh !== 12) hh += 12;
                        if (mer === 'am' && hh === 12) hh = 0;
                        return hh * 60 + mm;
                    };
                    const busy = this.schedules
                        .map(s => parseTime(s.time))
                        .filter(v => v !== null)
                        .sort((a,b) => a-b);
                    const start = 8*60, end = 18*60, step = 30;
                    const suggestions = [];
                    for (let t = start; t <= end - step; t += step) {
                        // Consider slot free if no busy time within +/- 20 minutes
                        const isFree = !busy.some(b => Math.abs(b - t) < 20);
                        if (isFree) suggestions.push(`${String(Math.floor(t/60)).padStart(2,'0')}:${String(t%60).padStart(2,'0')}`);
                        if (suggestions.length >= 5) break;
                    }
                    const toAmPm = (mins) => {
                        const hh24 = Math.floor(mins / 60);
                        const mm = mins % 60;
                        const mer = hh24 >= 12 ? 'pm' : 'am';
                        let hh12 = hh24 % 12; if (hh12 === 0) hh12 = 12;
                        return `${hh12}:${String(mm).padStart(2,'0')} ${mer}`;
                    };
                    this.suggestedSlots = suggestions.map(t => `Free: ${toAmPm(parseInt(t.split(':')[0],10)*60 + parseInt(t.split(':')[1],10))}`);
                },
                // Time input helpers
                sanitizeTimeDuringInput(val) {
                    if (!val) return '';
                    let s = val.toLowerCase();
                    // remove invalid characters except digits, colon, space, a, p, m
                    s = s.replace(/[^0-9apm:\s]/g, '');
                    // collapse spaces
                    s = s.replace(/\s+/g, ' ');
                    // enforce only one colon
                    const parts = s.split(':');
                    if (parts.length > 2) s = parts.slice(0,2).join(':');
                    return s;
                },
                normalizeTimeForStorage(val) {
                    if (!val) return '';
                    const s = val.trim().toLowerCase();
                    const m = s.match(/^(\d{1,2})[:]?([0-5]\d)\s*(am|pm)$/);
                    if (!m) return '';
                    let hh = parseInt(m[1], 10);
                    const mm = parseInt(m[2], 10);
                    const mer = m[3];
                    if (hh < 1) hh = 1; if (hh > 12) hh = ((hh - 1) % 12) + 1;
                    return `${hh}:${String(mm).padStart(2,'0')} ${mer}`;
                },
                addSchedule() {
                    this.schedules.push({ id: Date.now(), time: '', event: '', editing: true });
                    this.saveData();
                },
                editSchedule(id) {
                    const index = this.schedules.findIndex(schedule => schedule.id === id);
                    if (index !== -1) this.schedules[index].editing = true;
                },
                saveSchedule(id) {
                    const index = this.schedules.findIndex(schedule => schedule.id === id);
                    if (index !== -1) {
                        this.schedules[index].editing = false;
                        this.saveData();
                    }
                },
                deleteSchedule(id) {
                    this.schedules = this.schedules.filter(schedule => schedule.id !== id);
                    this.saveData();
                },
                addTask() {
                    this.tasks.push({ description: '', completed: false, priority: 'Low', deadline: '' });
                    this.saveData();
                },
                deleteTask(index) {
                    this.tasks.splice(index, 1);
                    this.saveData();
                },
                addExercise() {
                    this.exercises.push({ type: '', duration: '', notes: '' });
                    this.saveData();
                },
                deleteExercise(index) {
                    this.exercises.splice(index, 1);
                    this.saveData();
                },
                toggleWater(glassNumber) {
                    if (this.waterIntake === glassNumber) {
                        this.waterIntake = glassNumber - 1;
                    } else {
                        this.waterIntake = glassNumber;
                    }
                    this.saveData();
                },
                resetDayData() {
                    if (confirm('Are you sure you want to clear all data for this day?')) {
                        localStorage.removeItem(this.getStorageKey());
                        this.schedules = [];
                        this.tasks = [];
                        this.topGoals = ['', '', ''];
                        this.urgentTasks = '';
                        this.dailyNotes = '';
                        this.habits = [];
                        this.mood = '';
                        this.meals = { breakfast: '', lunch: '', dinner: '', snacks: '' };
                        this.waterIntake = 0;
                        this.exercises = [];
                        this.reflection = { wentWell: '', thankfulFor: '' };
                        this.saveData();
                        this.refreshCalendarPreviews();
                    }
                },
                toggleTheme() {
                    this.theme = this.theme === 'light' ? 'dark' : 'light';
                    localStorage.setItem('theme', this.theme);
                    document.documentElement.classList.toggle('dark', this.theme === 'dark');
                },
                scheduleNotifications() {
                    const now = new Date();
                    this.tasks.forEach(task => {
                        if (task.deadline && !task.completed) {
                            const deadlineTime = new Date(`${this.selectedDate} ${task.deadline}`);
                            const timeDiff = deadlineTime.getTime() - now.getTime();
                            if (timeDiff > 0 && timeDiff <= 30 * 60 * 1000) {
                                if (Notification.permission === 'granted') {
                                    new Notification('Daily Planner Reminder', {
                                        body: `Upcoming task: ${task.description} due at ${task.deadline}`,
                                        icon: '/favicon.ico'
                                    });
                                } else {
                                    alert(`Reminder: Upcoming task: ${task.description} due at ${task.deadline}`);
                                }
                            }
                        }
                    });
                }
            }
        }
    </script>
</body>
</html>
