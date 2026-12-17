{{-- Opens a ready-to-send WhatsApp message with the customer's request. --}}
@php($topics = ['New CCTV installation', 'CCTV repair or service', 'PoE or network setup', 'Computer or IT support', 'Bulk order'])
<form x-data="enquiryForm(@js($topics[0]))" @submit.prevent="send()" class="space-y-4 rounded-2xl bg-white p-6 text-ink sm:p-7">
    <label class="block">
        <span class="mb-1.5 block font-semibold">What do you need?</span>
        <select x-model="topic" class="field">
            @foreach ($topics as $topic)
                <option>{{ $topic }}</option>
            @endforeach
        </select>
    </label>
    <div class="grid gap-4 sm:grid-cols-2">
        <label class="block">
            <span class="mb-1.5 block font-semibold">Your name</span>
            <input required autocomplete="name" x-model="name" pattern=".*\S.*" title="Please fill this in" class="field">
        </label>
        <label class="block">
            <span class="mb-1.5 block font-semibold">Your area</span>
            <input required x-model="area" pattern=".*\S.*" title="Please fill this in" placeholder="e.g. Arun Nagar" class="field">
        </label>
    </div>
    <label class="block">
        <span class="mb-1.5 block font-semibold">Details <span class="font-normal text-muted">(optional)</span></span>
        <textarea rows="3" x-model="details" placeholder="Number of cameras, what stopped working, and so on" class="field"></textarea>
    </label>
    <button type="submit" class="btn btn-wa w-full"><x-icon name="whatsapp" /> Send on WhatsApp</button>
</form>
