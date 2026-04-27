import './bootstrap';
import 'flatpickr/dist/flatpickr.min.css';

import Alpine from 'alpinejs';
import persist from '@alpinejs/persist';
import flatpickr from 'flatpickr';

import chart01 from './components/charts/chart-01';
import chart02 from './components/charts/chart-02';
import chart03 from './components/charts/chart-03';

Alpine.plugin(persist);
window.Alpine = Alpine;
window.flatpickr = flatpickr;
Alpine.start();
