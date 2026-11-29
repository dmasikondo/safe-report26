<x-layouts::public title="Submit a report">

<div class="mx-auto max-w-3xl px-4 pb-28 pt-10">

    {{-- ── Page header ── --}}
    <header class="mb-8">
        <nav aria-label="Breadcrumb" class="mb-4">
            <ol class="flex items-center gap-1.5 text-sm text-zinc-500 dark:text-zinc-400" role="list">
                <li><a href="{{ route('home') }}" class="hover:text-brand-700 hover:underline dark:hover:text-brand-300">Home</a></li>
                <li aria-hidden="true"><flux:icon.chevron-right variant="micro" class="size-4" /></li>
                <li aria-current="page" class="font-medium text-zinc-800 dark:text-zinc-200">Submit a report</li>
            </ol>
        </nav>

        <p class="text-sm font-semibold uppercase tracking-wider text-brand-700 dark:text-brand-300">Anonymous report</p>
        <h1 class="mt-1 text-3xl font-bold tracking-tight text-zinc-900 dark:text-white sm:text-4xl">Submit a report</h1>
        <p class="mt-2 max-w-2xl text-zinc-600 dark:text-zinc-400">
            Tell us what happened in three short steps. You will get a private tracking token at the end so you can follow your report's progress.
        </p>

        <ul class="mt-4 flex flex-wrap gap-2" role="list">
            <li class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-800 ring-1 ring-brand-100 dark:bg-brand-950/50 dark:text-brand-200 dark:ring-brand-900">
                <flux:icon.eye-slash variant="micro" class="size-4" /> No name needed
            </li>
            <li class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-800 ring-1 ring-brand-100 dark:bg-brand-950/50 dark:text-brand-200 dark:ring-brand-900">
                <flux:icon.lock-closed variant="micro" class="size-4" /> Encrypted on arrival
            </li>
            <li class="inline-flex items-center gap-1.5 rounded-full bg-gold-50 px-3 py-1 text-xs font-semibold text-gold-800 ring-1 ring-gold-200 dark:bg-gold-900/30 dark:text-gold-200 dark:ring-gold-800">
                <flux:icon.clock variant="micro" class="size-4" /> About 5 minutes
            </li>
        </ul>
    </header>

    {{-- ── Wizard ── --}}
    <form
        method="POST"
        action="{{ route('report.store') }}"
        enctype="multipart/form-data"
        @submit.prevent="submit()"
        @keydown.escape.window="escapePressed()"
        x-data="{
            step: {{ $errors->any() ? 2 : 1 }},
            totalSteps: 3,
            selectedCategory: '{{ old('category') }}',
            categoryLabels: @js(collect(\App\Enums\ReportCategoryEnum::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])),
            files: [],
            fileError: '',
            maxFiles: {{ (int) config('safereport.attachments.max_files') }},
            maxBytes: {{ (int) config('safereport.attachments.max_kilobytes') * 1024 }},
            uploading: false,
            uploadPercent: 0,
            submitError: '',
            errors: {},
            allowedTypes: ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'],
            dragging: false,
            previewing: null,
            leaving: false,
            lastEscape: 0,
            quickExitUrl: @js(config('safereport.quick_exit_url')),

            init() {
                // With JavaScript on, files are sent from the list below, not from the input.
                this.$refs.picker.removeAttribute('name');

                window.addEventListener('beforeunload', (event) => {
                    if (!this.leaving && !this.uploading && this.hasUnsavedInput()) {
                        event.preventDefault();
                        event.returnValue = '';
                    }
                });
                window.addEventListener('pagehide', () => this.files.forEach((entry) => URL.revokeObjectURL(entry.previewUrl)));
            },
            hasUnsavedInput() {
                const typed = ['subject', 'body', 'incident_location', 'incident_date', 'organisation_involved', 'contact_hint']
                    .some((id) => document.getElementById(id)?.value.trim());

                return typed || this.files.length > 0 || this.selectedCategory !== '';
            },
            addFiles(fileList) {
                const messages = [];

                for (const file of Array.from(fileList)) {
                    if (this.files.length >= this.maxFiles) {
                        messages.push(`You can attach at most ${this.maxFiles} files.`);
                        break;
                    }
                    if (!this.allowedTypes.includes(file.type)) {
                        messages.push(`${file.name}: each file must be a photo (JPG, PNG or WEBP) or a PDF.`);
                        continue;
                    }
                    if (file.size > this.maxBytes) {
                        messages.push(`${file.name} is larger than 2 MB.`);
                        continue;
                    }
                    // A local blob: URL lets the reporter preview the file without uploading or downloading it.
                    this.files.push({
                        file,
                        isImage: file.type.startsWith('image/'),
                        isPdf: file.type === 'application/pdf',
                        previewUrl: URL.createObjectURL(file),
                    });
                }

                this.fileError = messages.join(' ');
            },
            dropFiles(event) {
                this.dragging = false;
                if (!this.uploading) this.addFiles(event.dataTransfer.files);
            },
            removeFile(index) {
                const [removed] = this.files.splice(index, 1);
                URL.revokeObjectURL(removed.previewUrl);
                this.fileError = '';
            },
            preview(index) {
                this.previewing = this.files[index];
                this.$refs.previewDialog.showModal();
            },
            closePreview() {
                this.$refs.previewDialog.close();
            },
            quickExit() {
                this.leaving = true;
                this.files.forEach((entry) => URL.revokeObjectURL(entry.previewUrl));
                this.files = [];
                this.$el.reset();

                // Don't tell the exit site where the visitor came from.
                const noReferrer = document.createElement('meta');
                noReferrer.name = 'referrer';
                noReferrer.content = 'no-referrer';
                document.head.append(noReferrer);

                window.location.replace(this.quickExitUrl);
            },
            escapePressed() {
                if (this.$refs.previewDialog.open) return;

                const now = Date.now();
                if (now - this.lastEscape < 800) this.quickExit();
                this.lastEscape = now;
            },
            formatSize(bytes) {
                return (bytes / 1024 / 1024).toFixed(2) + ' MB';
            },
            fieldError(name) {
                return (this.errors[name] ?? [])[0] ?? '';
            },
            attachmentErrors() {
                return Object.entries(this.errors)
                    .filter(([key]) => key === 'attachments' || key.startsWith('attachments.'))
                    .map(([, messages]) => messages[0]);
            },
            submit() {
                if (this.uploading) return;

                const data = new FormData(this.$el);
                data.delete('attachments[]');
                this.files.forEach((entry) => data.append('attachments[]', entry.file));

                const xhr = new XMLHttpRequest();
                xhr.open('POST', this.$el.action);
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

                xhr.upload.onprogress = (event) => {
                    if (event.lengthComputable) {
                        this.uploadPercent = Math.round((event.loaded / event.total) * 100);
                    }
                };
                xhr.onload = () => {
                    let response = {};
                    try { response = JSON.parse(xhr.responseText); } catch (e) {}

                    if (xhr.status === 200 && response.redirect) {
                        this.leaving = true;
                        window.location.href = response.redirect;
                        return;
                    }

                    this.uploading = false;

                    if (xhr.status === 422) {
                        this.errors = response.errors ?? {};
                        const onlyCategory = Object.keys(this.errors).every((key) => key === 'category');
                        this.goTo(onlyCategory ? 1 : 2);
                    } else if (xhr.status === 413) {
                        this.submitError = 'Your files are too large to upload. Each file must be 2 MB or smaller.';
                    } else if (xhr.status === 419) {
                        this.submitError = 'Your session expired. Refresh the page and submit again.';
                    } else {
                        this.submitError = 'Something went wrong while submitting. Please try again.';
                    }
                };
                xhr.onerror = () => {
                    this.uploading = false;
                    this.submitError = 'The upload failed. Check your connection and try again.';
                };

                this.errors = {};
                this.submitError = '';
                this.uploadPercent = 0;
                this.uploading = true;
                xhr.send(data);
            },
            departmentName() {
                const select = document.getElementById('department_id');
                return select && select.value ? select.options[select.selectedIndex].text.trim() : 'Not specified';
            },

            next() {
                if (this.validate()) this.goTo(this.step + 1);
            },
            prev() {
                this.goTo(this.step - 1);
            },
            goTo(step, fieldId = null) {
                this.step = step;
                window.scrollTo(0, 0);
                this.$nextTick(() => document.getElementById(fieldId ?? `step-${step}-title`)?.focus({ preventScroll: !fieldId }));
            },
            validate() {
                if (this.step === 1 && !this.selectedCategory) {
                    alert('Please select a category to continue.');
                    return false;
                }
                return true;
            },
        }"
    >
        @csrf

        <div class="rounded-2xl bg-white dark:bg-zinc-900 card-stack ring-1 ring-zinc-200 dark:ring-zinc-800 p-6 sm:p-8">

            {{-- ──────────────────────────────────────────────────────────── --}}
            {{-- Step 1: Category                                             --}}
            {{-- ──────────────────────────────────────────────────────────── --}}
            <div x-show="step === 1" x-transition.opacity>
                <x-report.step-header
                    :step="1"
                    :total="3"
                    title="Select a category"
                    description="Choose the type of misconduct you want to report. Your identity is never disclosed."
                />

                @if ($errors->has('category'))
                    <div class="mb-4">
                        <x-report.field-error name="category" />
                    </div>
                @endif
                <p x-show="fieldError('category')" x-text="fieldError('category')" style="display: none" class="mb-4 text-xs text-red-600 dark:text-red-400" role="alert"></p>

                <div class="grid grid-cols-2 gap-x-4 gap-y-5 sm:grid-cols-3">
                    @foreach (\App\Enums\ReportCategoryEnum::cases() as $category)
                        <x-report.category-card
                            :category="$category"
                            :selected="old('category') === $category->value"
                        />
                    @endforeach
                </div>

                {{-- Hidden input kept in sync with Alpine selectedCategory --}}
                <input type="hidden" name="category" :value="selectedCategory" />

                <div class="mt-8 flex justify-end">
                    <flux:button
                        type="button"
                        variant="primary"
                        @click="next()"
                        class="px-6"
                        icon:trailing="arrow-right"
                    >
                        Continue
                    </flux:button>
                </div>
            </div>

            {{-- ──────────────────────────────────────────────────────────── --}}
            {{-- Step 2: Report details                                       --}}
            {{-- ──────────────────────────────────────────────────────────── --}}
            <div x-show="step === 2" x-transition.opacity>
                <x-report.step-header
                    :step="2"
                    :total="3"
                    title="Report details"
                    description="Provide as much detail as you can. The more specific, the easier it is to investigate."
                />

                {{-- Subject --}}
                <div class="mb-5">
                    <label for="subject" class="mb-1.5 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                        Subject <span class="text-red-500">*</span>
                    </label>
                    <input
                        id="subject"
                        name="subject"
                        type="text"
                        maxlength="200"
                        value="{{ old('subject') }}"
                        placeholder="Brief summary of what happened…"
                        class="w-full rounded-lg border @error('subject') border-red-400 dark:border-red-600 @else border-zinc-300 dark:border-zinc-700 @enderror bg-white dark:bg-zinc-800 px-3.5 py-2.5 text-sm text-zinc-900 dark:text-zinc-100 placeholder:text-zinc-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                    />
                    <x-report.field-error name="subject" />
                    <p x-show="fieldError('subject')" x-text="fieldError('subject')" style="display: none" class="mt-1 text-xs text-red-600 dark:text-red-400" role="alert"></p>
                </div>

                {{-- Body --}}
                <div class="mb-5">
                    <label for="body" class="mb-1.5 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                        Full description <span class="text-red-500">*</span>
                    </label>
                    <textarea
                        id="body"
                        name="body"
                        rows="7"
                        maxlength="10000"
                        placeholder="Describe what happened, who was involved, when, and where. Stick to facts you observed or have evidence of."
                        class="w-full rounded-lg border @error('body') border-red-400 dark:border-red-600 @else border-zinc-300 dark:border-zinc-700 @enderror bg-white dark:bg-zinc-800 px-3.5 py-2.5 text-sm text-zinc-900 dark:text-zinc-100 placeholder:text-zinc-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition resize-y"
                    >{{ old('body') }}</textarea>
                    <x-report.field-error name="body" />
                    <p x-show="fieldError('body')" x-text="fieldError('body')" style="display: none" class="mt-1 text-xs text-red-600 dark:text-red-400" role="alert"></p>
                </div>

                {{-- Where it happened --}}
                <div class="mb-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="department_id" class="mb-1.5 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                            Department
                        </label>
                        <select
                            id="department_id"
                            name="department_id"
                            class="w-full rounded-lg border @error('department_id') border-red-400 dark:border-red-600 @else border-zinc-300 dark:border-zinc-700 @enderror bg-white dark:bg-zinc-800 px-3.5 py-2.5 text-sm text-zinc-900 dark:text-zinc-100 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                        >
                            <option value="">Select a department (optional)</option>
                            @foreach ($departments as $department)
                                <option value="{{ $department->id }}" @selected((string) old('department_id') === (string) $department->id)>
                                    {{ $department->name }}
                                </option>
                            @endforeach
                            <option value="">Other / not listed</option>
                        </select>
                        <x-report.field-error name="department_id" />
                        <p x-show="fieldError('department_id')" x-text="fieldError('department_id')" style="display: none" class="mt-1 text-xs text-red-600 dark:text-red-400" role="alert"></p>
                    </div>
                    <div>
                        <label for="incident_location" class="mb-1.5 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                            Specific place
                            <span class="text-xs font-normal text-zinc-400">(optional)</span>
                        </label>
                        <input
                            id="incident_location"
                            name="incident_location"
                            type="text"
                            maxlength="200"
                            value="{{ old('incident_location') }}"
                            placeholder="e.g. Block C, Room 4"
                            class="w-full rounded-lg border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-3.5 py-2.5 text-sm text-zinc-900 dark:text-zinc-100 placeholder:text-zinc-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                        />
                        <x-report.field-error name="incident_location" />
                        <p x-show="fieldError('incident_location')" x-text="fieldError('incident_location')" style="display: none" class="mt-1 text-xs text-red-600 dark:text-red-400" role="alert"></p>
                    </div>
                    <p class="flex items-start gap-1.5 text-xs text-zinc-500 dark:text-zinc-400 sm:col-span-2">
                        <flux:icon.information-circle variant="micro" class="mt-px size-4 shrink-0" />
                        Share only what is needed. In a small department, a few extra details can identify you.
                    </p>
                </div>

                <div class="mb-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="incident_date" class="mb-1.5 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                            Approximate date of incident
                        </label>
                        <input
                            id="incident_date"
                            name="incident_date"
                            type="text"
                            maxlength="100"
                            value="{{ old('incident_date') }}"
                            placeholder="e.g. March 2026 or last semester"
                            class="w-full rounded-lg border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-3.5 py-2.5 text-sm text-zinc-900 dark:text-zinc-100 placeholder:text-zinc-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                        />
                        <x-report.field-error name="incident_date" />
                        <p x-show="fieldError('incident_date')" x-text="fieldError('incident_date')" style="display: none" class="mt-1 text-xs text-red-600 dark:text-red-400" role="alert"></p>
                    </div>
                    <div>
                        <label for="organisation_involved" class="mb-1.5 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                            Person or office involved
                        </label>
                        <input
                            id="organisation_involved"
                            name="organisation_involved"
                            type="text"
                            maxlength="200"
                            value="{{ old('organisation_involved') }}"
                            placeholder="e.g. a job title, office or company"
                            class="w-full rounded-lg border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-3.5 py-2.5 text-sm text-zinc-900 dark:text-zinc-100 placeholder:text-zinc-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                        />
                        <x-report.field-error name="organisation_involved" />
                        <p x-show="fieldError('organisation_involved')" x-text="fieldError('organisation_involved')" style="display: none" class="mt-1 text-xs text-red-600 dark:text-red-400" role="alert"></p>
                    </div>
                </div>

                {{-- Evidence attachments --}}
                <div class="mb-5">
                    <label for="attachments" class="mb-1.5 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                        Evidence
                        <span class="text-xs font-normal text-zinc-400">(optional — up to {{ config('safereport.attachments.max_files') }} files, 2 MB each)</span>
                    </label>
                    {{-- Without JavaScript this is a normal multi-file input; with it, files are added one at a time below. --}}
                    <input
                        id="attachments"
                        name="attachments[]"
                        type="file"
                        multiple
                        accept="image/jpeg,image/png,image/webp,application/pdf"
                        x-ref="picker"
                        @change="addFiles($event.target.files); $event.target.value = ''"
                        x-bind:class="'sr-only'"
                        class="block w-full rounded-lg border @if ($errors->has('attachments') || $errors->has('attachments.*')) border-red-400 dark:border-red-600 @else border-zinc-300 dark:border-zinc-700 @endif bg-white dark:bg-zinc-800 text-sm text-zinc-700 dark:text-zinc-300 file:mr-3 file:border-0 file:bg-brand-50 file:px-3.5 file:py-2.5 file:text-sm file:font-medium file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-950 dark:file:text-brand-200"
                    />

                    <ul x-show="files.length" style="display: none" class="mb-2 space-y-2">
                        <template x-for="(entry, index) in files" :key="entry.file.name + entry.file.size + index">
                            <li class="flex items-center gap-3 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800/50 p-2">
                                <button type="button" x-on:click="preview(index)" class="shrink-0 rounded-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500" :aria-label="'Preview ' + entry.file.name">
                                    <template x-if="entry.isImage">
                                        <img :src="entry.previewUrl" alt="" class="size-14 rounded-md object-cover ring-1 ring-zinc-200 transition hover:opacity-80 dark:ring-zinc-700" />
                                    </template>
                                    <template x-if="!entry.isImage">
                                        <span class="flex size-14 items-center justify-center rounded-md bg-white ring-1 ring-zinc-200 transition hover:bg-brand-50 dark:bg-zinc-900 dark:ring-zinc-700">
                                            <flux:icon.document-text class="size-7 text-red-500/80" />
                                        </span>
                                    </template>
                                </button>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-zinc-800 dark:text-zinc-200" x-text="entry.file.name"></p>
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400" x-text="(entry.isPdf ? 'PDF · ' : 'Photo · ') + formatSize(entry.file.size)"></p>
                                </div>
                                <flux:button type="button" variant="ghost" size="sm" icon="eye" x-on:click="preview(index)">
                                    <span class="hidden sm:inline">Preview</span>
                                </flux:button>
                                <flux:button type="button" variant="ghost" size="sm" icon="x-mark" x-on:click="removeFile(index)" x-bind:disabled="uploading" aria-label="Remove file" />
                            </li>
                        </template>
                    </ul>

                    {{-- Drop zone (JavaScript only; without it the plain file input above is used) --}}
                    <div
                        x-show="files.length < maxFiles"
                        style="display: none"
                        x-on:dragover.prevent="dragging = true"
                        x-on:dragleave.prevent="dragging = false"
                        x-on:drop.prevent="dropFiles($event)"
                        class="flex flex-col items-center gap-2 rounded-xl border-2 border-dashed px-4 py-6 text-center transition"
                        :class="dragging
                            ? 'border-brand-500 bg-brand-50 dark:bg-brand-950/40'
                            : 'border-zinc-300 bg-zinc-50/60 dark:border-zinc-700 dark:bg-zinc-800/30'"
                    >
                        <flux:icon.arrow-up-tray class="size-7 text-brand-500" />
                        <p class="text-sm text-zinc-700 dark:text-zinc-300">
                            <span class="font-medium">Drag and drop a file here</span>, or
                        </p>
                        <flux:button
                            type="button"
                            size="sm"
                            icon="plus"
                            x-on:click="$refs.picker.click()"
                            x-bind:disabled="uploading"
                        >
                            <span x-text="files.length ? 'Add another file' : 'Choose a file'"></span>
                        </flux:button>
                    </div>
                    <p x-show="true" style="display: none" class="mt-1.5 text-xs text-zinc-500 dark:text-zinc-400" x-text="files.length + ' of ' + maxFiles + ' files added' + (files.length ? ' · select a file to preview it' : '')"></p>

                    <p x-show="fileError" x-text="fileError" class="mt-1.5 text-xs text-red-600 dark:text-red-400" role="alert"></p>
                    <template x-for="message in attachmentErrors()" :key="message">
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400" x-text="message"></p>
                    </template>
                    <div class="mt-2 space-y-1 text-xs text-zinc-500 dark:text-zinc-400">
                        <p>Photos (JPG, PNG, WEBP) or PDF documents. Files are encrypted as soon as they arrive.</p>
                        <p>Hidden photo details such as GPS location, phone model and the time taken are removed automatically.</p>
                        <p class="text-amber-700 dark:text-amber-400">PDFs can contain the author's name or computer account. Check the document properties before attaching one.</p>
                    </div>
                    <x-report.field-error name="attachments" />
                    @foreach ($errors->get('attachments.*') as $messages)
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $messages[0] }}</p>
                    @endforeach
                    @if ($errors->any())
                        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">For your security, attached files are not kept when the form is returned with a problem — please attach them again.</p>
                    @endif
                </div>

                <div class="mb-2">
                    <label for="contact_hint" class="mb-1.5 block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                        Preferred contact method
                        <span class="text-xs font-normal text-zinc-400">(optional — for follow-up only)</span>
                    </label>
                    <input
                        id="contact_hint"
                        name="contact_hint"
                        type="text"
                        value="{{ old('contact_hint') }}"
                        placeholder="e.g. Signal username, encrypted email — never your real name"
                        class="w-full rounded-lg border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-3.5 py-2.5 text-sm text-zinc-900 dark:text-zinc-100 placeholder:text-zinc-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                    />
                    <p class="mt-1.5 text-xs text-zinc-400">
                        Stored encrypted, visible only to investigators. Do not use identifying details.
                    </p>
                    <x-report.field-error name="contact_hint" />
                    <p x-show="fieldError('contact_hint')" x-text="fieldError('contact_hint')" style="display: none" class="mt-1 text-xs text-red-600 dark:text-red-400" role="alert"></p>
                </div>

                <div class="mt-8 flex justify-between gap-3">
                    <flux:button type="button" variant="ghost" @click="prev()" icon="arrow-left">
                        Back
                    </flux:button>
                    <flux:button type="button" variant="primary" @click="next()" class="px-6" icon:trailing="arrow-right">
                        Review report
                    </flux:button>
                </div>
            </div>

            {{-- ──────────────────────────────────────────────────────────── --}}
            {{-- Step 3: Review & submit                                      --}}
            {{-- ──────────────────────────────────────────────────────────── --}}
            <div x-show="step === 3" x-transition.opacity>
                <x-report.step-header
                    :step="3"
                    :total="3"
                    title="Review and submit"
                    description="Read through your report before submitting. Once submitted you cannot edit it."
                />

                {{-- Review card (reads live form values). "Edit" jumps back to the field. --}}
                @php
                    $reviewLabel = 'mt-0.5 w-28 shrink-0 text-xs font-semibold uppercase tracking-wider text-zinc-400';
                    $editLink = 'ml-auto shrink-0 rounded text-xs font-medium text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 dark:text-brand-300';
                @endphp
                <div class="mb-6 divide-y divide-zinc-100 dark:divide-zinc-800 rounded-xl border border-zinc-200 dark:border-zinc-700 overflow-hidden">
                    <div class="flex items-start gap-3 px-4 py-3 bg-zinc-50 dark:bg-zinc-800/50">
                        <span class="{{ $reviewLabel }}">Category</span>
                        <span class="text-sm text-zinc-800 dark:text-zinc-200 font-medium"
                              x-text="selectedCategory ? (categoryLabels[selectedCategory] ?? selectedCategory) : '—'"></span>
                        <button type="button" class="{{ $editLink }}" x-on:click="goTo(1)" x-bind:disabled="uploading">Edit<span class="sr-only"> category</span></button>
                    </div>
                    <div class="flex items-start gap-3 px-4 py-3">
                        <span class="{{ $reviewLabel }}">Department</span>
                        <span class="text-sm text-zinc-800 dark:text-zinc-200"
                              x-text="step === 3 ? departmentName() : ''"></span>
                        <button type="button" class="{{ $editLink }}" x-on:click="goTo(2, 'department_id')" x-bind:disabled="uploading">Edit<span class="sr-only"> department</span></button>
                    </div>
                    <div class="flex items-start gap-3 px-4 py-3 bg-zinc-50 dark:bg-zinc-800/50">
                        <span class="{{ $reviewLabel }}">Subject</span>
                        <span class="min-w-0 break-words text-sm text-zinc-800 dark:text-zinc-200"
                              x-text="step === 3 ? (document.getElementById('subject')?.value || '—') : ''"></span>
                        <button type="button" class="{{ $editLink }}" x-on:click="goTo(2, 'subject')" x-bind:disabled="uploading">Edit<span class="sr-only"> subject</span></button>
                    </div>
                    <div class="flex items-start gap-3 px-4 py-3">
                        <span class="{{ $reviewLabel }}">Description</span>
                        <span class="max-h-64 min-w-0 overflow-y-auto whitespace-pre-wrap break-words text-sm text-zinc-800 dark:text-zinc-200"
                              x-text="step === 3 ? (document.getElementById('body')?.value || '—') : ''"></span>
                        <button type="button" class="{{ $editLink }}" x-on:click="goTo(2, 'body')" x-bind:disabled="uploading">Edit<span class="sr-only"> description</span></button>
                    </div>
                    <div class="flex items-start gap-3 px-4 py-3 bg-zinc-50 dark:bg-zinc-800/50">
                        <span class="{{ $reviewLabel }}">Evidence</span>
                        <span x-show="!files.length" class="text-sm text-zinc-800 dark:text-zinc-200">None</span>
                        <ul x-show="files.length" style="display: none" class="flex min-w-0 flex-wrap gap-3">
                            <template x-for="(entry, index) in files" :key="'review-' + entry.file.name + index">
                                <li>
                                    <button type="button" x-on:click="preview(index)" class="flex items-center gap-2 rounded text-left hover:underline focus-visible:outline-2 focus-visible:outline-brand-500" :aria-label="'Preview ' + entry.file.name">
                                        <template x-if="entry.isImage">
                                            <img :src="entry.previewUrl" alt="" class="size-10 rounded object-cover ring-1 ring-zinc-200 dark:ring-zinc-700" />
                                        </template>
                                        <template x-if="!entry.isImage">
                                            <flux:icon.document-text class="size-6 text-red-500/80" />
                                        </template>
                                        <span class="max-w-40 truncate text-sm text-zinc-800 dark:text-zinc-200" x-text="entry.file.name"></span>
                                    </button>
                                </li>
                            </template>
                        </ul>
                        <button type="button" class="{{ $editLink }}" x-on:click="goTo(2, 'attachments')" x-bind:disabled="uploading">Edit<span class="sr-only"> evidence</span></button>
                    </div>
                </div>

                {{-- Privacy notice --}}
                <div class="mb-6 flex gap-3 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 p-4">
                    <flux:icon.lock-closed class="mt-0.5 size-5 shrink-0 text-amber-600 dark:text-amber-400" />
                    <div class="text-sm">
                        <p class="font-medium text-amber-800 dark:text-amber-300">Your anonymity is protected</p>
                        <p class="mt-0.5 text-amber-700 dark:text-amber-400">
                            We do not log IP addresses or browser fingerprints. No personal data is collected unless you voluntarily provided a contact method.
                        </p>
                    </div>
                </div>

                {{-- Upload progress --}}
                <div x-show="uploading" style="display: none" class="mb-6" role="status" aria-live="polite">
                    <div class="mb-1.5 flex justify-between text-sm">
                        <span class="font-medium text-zinc-700 dark:text-zinc-300"
                              x-text="uploadPercent < 100 ? (files.length ? 'Uploading files…' : 'Sending report…') : 'Encrypting your report…'"></span>
                        <span class="tabular-nums text-zinc-500 dark:text-zinc-400" x-text="uploadPercent + '%'"></span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
                        <div class="h-full rounded-full bg-brand-600 transition-all duration-200"
                             :class="uploadPercent === 100 && 'animate-pulse'"
                             :style="'width: ' + uploadPercent + '%'"></div>
                    </div>
                </div>

                <p x-show="submitError" x-text="submitError" style="display: none" class="mb-4 text-sm text-red-600 dark:text-red-400" role="alert"></p>

                <div class="flex justify-between gap-3">
                    <flux:button type="button" variant="ghost" @click="prev()" icon="arrow-left" x-bind:disabled="uploading">
                        Back
                    </flux:button>
                    <flux:button type="submit" variant="primary" class="px-6" icon="paper-airplane" x-bind:disabled="uploading">
                        <span x-text="uploading ? 'Submitting…' : 'Submit report'">Submit report</span>
                    </flux:button>
                </div>
            </div>

        </div>

        {{-- File preview. Shows the file from a local blob: URL, so nothing is uploaded or downloaded. --}}
        <dialog
            x-ref="previewDialog"
            x-on:close="previewing = null"
            x-on:click.self="closePreview()"
            aria-labelledby="preview-title"
            class="m-auto w-[min(56rem,calc(100vw-2rem))] max-h-[calc(100vh-2rem)] overflow-hidden rounded-2xl bg-white p-0 text-zinc-900 shadow-2xl backdrop:bg-zinc-950/70 backdrop:backdrop-blur-sm dark:bg-zinc-900 dark:text-zinc-100"
        >
            <template x-if="previewing">
                <div class="flex max-h-[calc(100vh-2rem)] flex-col">
                    <div class="flex items-center gap-3 border-b border-zinc-200 px-4 py-3 dark:border-zinc-800">
                        <div class="min-w-0 flex-1">
                            <p id="preview-title" class="truncate font-semibold" x-text="previewing.file.name"></p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                <span x-text="formatSize(previewing.file.size)"></span>
                                · Preview only. This file has not been sent yet.
                            </p>
                        </div>
                        <flux:button type="button" variant="ghost" size="sm" icon="x-mark" x-on:click="closePreview()" aria-label="Close preview" />
                    </div>

                    <div class="min-h-0 flex-1 overflow-auto bg-zinc-100 dark:bg-zinc-950">
                        <template x-if="previewing.isImage">
                            <img :src="previewing.previewUrl" :alt="'Preview of ' + previewing.file.name" class="mx-auto max-h-[75vh] w-auto object-contain" />
                        </template>
                        <template x-if="previewing.isPdf">
                            <iframe :src="previewing.previewUrl" :title="'Preview of ' + previewing.file.name" class="h-[75vh] w-full border-0 bg-white"></iframe>
                        </template>
                    </div>

                    <div x-show="previewing.isPdf" class="border-t border-zinc-200 px-4 py-2.5 text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                        PDF not showing?
                        <a :href="previewing.previewUrl" target="_blank" rel="noopener" class="font-medium text-brand-700 hover:underline dark:text-brand-300">Open it in a new tab</a>.
                        It still stays on your device.
                    </div>
                </div>
            </template>
        </dialog>

        {{-- Quick exit: leaves for a neutral site and replaces this page in the browser history. --}}
        <div class="fixed bottom-4 right-4 z-50 flex flex-col items-end gap-1">
            <a
                href="{{ config('safereport.quick_exit_url') }}"
                x-on:click.prevent="quickExit()"
                rel="noreferrer"
                class="inline-flex items-center gap-1.5 rounded-full bg-red-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-red-900/30 transition hover:bg-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-500"
            >
                <flux:icon.arrow-right-start-on-rectangle variant="micro" class="size-4" />
                Quick exit
            </a>
            <span x-show="true" style="display: none" class="rounded bg-white/80 px-1.5 text-[11px] text-zinc-500 backdrop-blur dark:bg-zinc-900/80 dark:text-zinc-400">or press Esc twice</span>
        </div>

        <p class="mt-6 text-center text-xs text-zinc-400 dark:text-zinc-600">
            Reports are handled confidentially under our
            <a href="#" class="underline hover:text-zinc-600 dark:hover:text-zinc-400">Whistleblower Policy</a>.
            Retaliation against reporters is prohibited.
        </p>

    </form>
</div>

</x-layouts::public>
