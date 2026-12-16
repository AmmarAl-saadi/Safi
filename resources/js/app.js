import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import html2canvas from 'html2canvas';
import { jsPDF } from 'jspdf';

window.Alpine = Alpine;
window.Chart = Chart;
window.html2canvas = html2canvas;
window.jsPDF = jsPDF;

window.exportReportPdf = function(url) {
    // Open in a clean new window/tab designed for A4 landscape PDF export with vector typography
    const printWindow = window.open(url, '_blank');
    if (printWindow) {
        printWindow.focus();
    }
};

Alpine.start();
