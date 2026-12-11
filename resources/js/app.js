import './echo';

const calendar = document.querySelector('[data-live-channel]');

if (calendar) {
    window.Echo.private(calendar.dataset.liveChannel)
        .listen('.booking.changed', () => window.location.reload());
}
