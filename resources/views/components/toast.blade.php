<div
    x-data="{ show: false, message: '', tone: 'notice' }"
    x-on:toast.window="message = $event.detail.message; tone = $event.detail.tone ?? 'notice'; show = true; setTimeout(() => show = false, 4000)"
    x-show="show"
    x-cloak
    role="status"
    aria-live="polite"
    :class="tone === 'success' ? 'bg-woodland' : 'bg-sand'"
    class="fixed inset-x-4 bottom-4 z-50 mx-auto max-w-md border-[1.5px] border-ink px-4 py-3 font-data text-[15px] font-medium uppercase tracking-[0.12em]"
    x-text="message"
></div>
