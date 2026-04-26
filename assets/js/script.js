document.addEventListener('DOMContentLoaded', () => {
    // Add fade-in animation to main content children
    const cards = document.querySelectorAll('.card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.animation = `fadeIn 0.5s ease forwards ${index * 0.1}s`;
    });

    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    if (alerts.length > 0) {
        setTimeout(() => {
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    }

    // Interactive Table Rows
    const tableRows = document.querySelectorAll('.table tbody tr');
    tableRows.forEach(row => {
        row.style.cursor = 'pointer';
        // Add subtle click effect if needed
    });
});

// Function to play sound for queue calling
function panggilAntrean(nomor, poli) {
    // In a real app, you would use Text-to-Speech API or pre-recorded audio files
    console.log(`Memanggil antrean ${nomor} ke ${poli}`);
    
    if ('speechSynthesis' in window) {
        const text = `Nomor antrean, ${nomor.split('').join(' ')}, silakan menuju ke ${poli}`;
        const msg = new SpeechSynthesisUtterance(text);
        msg.lang = 'id-ID';
        window.speechSynthesis.speak(msg);
    }
}
