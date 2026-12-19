{{-- Filament marks today only by text colour; with the navy primary that is invisible. --}}
<style>
    .fi-fo-date-time-picker .fi-fo-date-time-picker-calendar .fi-fo-date-time-picker-calendar-day.fi-fo-date-time-picker-calendar-day-today {
        font-weight: 700;
        box-shadow: inset 0 0 0 1.5px #102c40;
    }

    .fi-fo-date-time-picker .fi-fo-date-time-picker-calendar .fi-fo-date-time-picker-calendar-day.fi-selected,
    .fi-fo-date-time-picker .fi-fo-date-time-picker-calendar .fi-fo-date-time-picker-calendar-day.fi-selected:is(:hover, :focus-visible) {
        background-color: #102c40;
        color: #ffffff;
    }

    .dark .fi-fo-date-time-picker .fi-fo-date-time-picker-calendar .fi-fo-date-time-picker-calendar-day.fi-fo-date-time-picker-calendar-day-today {
        box-shadow: inset 0 0 0 1.5px #dbff00;
    }

    .dark .fi-fo-date-time-picker .fi-fo-date-time-picker-calendar .fi-fo-date-time-picker-calendar-day.fi-selected,
    .dark .fi-fo-date-time-picker .fi-fo-date-time-picker-calendar .fi-fo-date-time-picker-calendar-day.fi-selected:is(:hover, :focus-visible) {
        background-color: #dbff00;
        color: #102c40;
    }
</style>
