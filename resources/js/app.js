import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import interactionPlugin from '@fullcalendar/interaction';
import { createIcons, icons } from 'lucide';

window.Alpine = Alpine;
window.Chart = Chart;
window.FullCalendarLib = { Calendar, dayGridPlugin, interactionPlugin };

window.lucideRefresh = () => {
    createIcons({ icons });
};

document.addEventListener('DOMContentLoaded', () => {
    window.lucideRefresh();
});

Alpine.start();
