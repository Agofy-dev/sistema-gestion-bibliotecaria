@props(['type' => 'success', 'message' => ''])

@if ($message)
    @if ($type === 'error')
        <div role="alert" aria-live="assertive" aria-atomic="true" class="bg-red-50 border-l-4 border-red-700 p-4 rounded-r-lg shadow-sm border border-red-200/60 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <svg class="w-5 h-5 text-red-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
                <span class="text-sm font-semibold text-red-900 font-sans">
                    {{ $message }}
                </span>
            </div>
        </div>
    @else
        <div role="status" aria-live="polite" aria-atomic="true" class="bg-emerald-50 border-l-4 border-emerald-700 p-4 rounded-r-lg shadow-sm border border-emerald-200/60 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <svg class="w-5 h-5 text-emerald-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                <span class="text-sm font-semibold text-emerald-900 font-sans">
                    {{ $message }}
                </span>
            </div>
        </div>
    @endif
@endif
