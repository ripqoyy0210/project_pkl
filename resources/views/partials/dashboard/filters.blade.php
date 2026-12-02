<section class="filter-panel">
    <div class="filter-panel__copy">
        <span class="section-kicker">Analisis</span>
        <h2>Filter performa</h2>
        <p>Sesuaikan periode dan channel untuk melihat data yang relevan.</p>
    </div>
    <form class="filters">
        <input type="hidden" name="section" value="{{ $section }}">
        <label>Mulai<input type="date" name="start_date" value="{{ request('start_date') }}"></label>
        <label>Sampai<input type="date" name="end_date" value="{{ request('end_date') }}"></label>
        <label>Channel
            <select name="channel">
                <option value="">Semua channel</option>
                @foreach($channels as $channel)
                    <option @selected(request('channel') === $channel)>{{ $channel }}</option>
                @endforeach
            </select>
        </label>
        <button class="button">Terapkan Filter</button>
    </form>
</section>
