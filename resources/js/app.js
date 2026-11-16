// Feature modules are loaded only on pages that need them (keeps other pages light).
if (document.getElementById('shipment-map')) {
    import('./shipment-map.js');
}
if (document.getElementById('global-map')) {
    import('./global-map.js');
}
if (document.querySelector('[data-chart]')) {
    import('./dashboard-charts.js');
}
if (document.getElementById('weather-widget')) {
    import('./weather.js');
}
if (document.getElementById('geocode-box')) {
    import('./geocode.js');
}
