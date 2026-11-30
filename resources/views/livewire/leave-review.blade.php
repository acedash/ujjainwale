<div class="rounded-2xl">
    @if($submitted)
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-5 rounded-2xl font-sans text-sm">
            <div class="flex items-center gap-2 font-bold text-base mb-1">
                <svg class="w-5 h-5 text-emerald-600 fill-current" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                Thank you for your review!
            </div>
            <p class="text-xs text-emerald-700">Your review has been submitted and is currently pending moderation. It will appear publicly once verified by our team.</p>
        </div>
    @elseif(!auth()->check())
        <div class="bg-white border border-gray-200 rounded-2xl p-6 text-center">
            <p class="font-sans text-sm text-gray-600 mb-4">
                You must be logged in to leave a review and rating for this business.
            </p>
            <a href="{{ route('login') }}" class="inline-flex items-center gap-2 bg-city-accent hover:bg-city-accent-hover text-white font-bold text-xs py-2.5 px-5 rounded-xl transition-all shadow-xs">
                Log In or Register to Review
            </a>
        </div>
    @else
        <form wire:submit="submit" class="space-y-4">
            <div>
                <label class="block font-sans font-bold text-xs uppercase tracking-wider text-gray-700 mb-2">Rating</label>
                <div class="flex gap-1.5 items-center">
                    @for($i = 1; $i <= 5; $i++)
                        <button type="button" wire:click="$set('rating', {{ $i }})" class="focus:outline-none p-1 transition-transform hover:scale-110">
                            <svg class="w-7 h-7 {{ $rating >= $i ? 'text-amber-400 fill-current' : 'text-gray-300 hover:text-amber-300 fill-current' }} transition-colors" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                            </svg>
                        </button>
                    @endfor
                    <span class="text-xs font-bold text-gray-600 ml-2">
                        @if($rating == 5) Excellent
                        @elseif($rating == 4) Very Good
                        @elseif($rating == 3) Average
                        @elseif($rating == 2) Poor
                        @elseif($rating == 1) Terrible
                        @endif
                    </span>
                </div>
                @error('rating') <span class="text-red-500 text-xs mt-1 block font-sans">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="body" class="block font-sans font-bold text-xs uppercase tracking-wider text-gray-700 mb-2">Your Review & Feedback</label>
                <textarea wire:model="body" id="body" rows="4" class="w-full border-gray-200 rounded-xl p-3.5 font-sans text-sm focus:border-city-accent focus:ring-1 focus:ring-city-accent placeholder-gray-400 bg-white" placeholder="Share your experience with this business (service quality, punctuality, pricing, etc.)..."></textarea>
                @error('body') <span class="text-red-500 text-xs mt-1 block font-sans">{{ $message }}</span> @enderror
            </div>

            <button type="submit" class="bg-ink hover:bg-black text-white font-bold text-xs py-2.5 px-6 rounded-xl transition-all shadow-xs disabled:opacity-50 inline-flex items-center gap-2" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="submit">Submit Review</span>
                <span wire:loading wire:target="submit">Submitting...</span>
            </button>
        </form>
    @endif
</div>
