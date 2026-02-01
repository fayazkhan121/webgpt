/**
 * Theme Toggle - Dark/Light Mode
 */

$(document).ready(function() {
    // Check saved theme
    const savedTheme = localStorage.getItem('theme') || 'light';
    if (savedTheme === 'dark') {
        $('body').addClass('dark-mode');
    }
    
    // Theme toggle button
    if ($('#themeToggle').length === 0) {
        const themeBtn = $('<a>').attr('href', '#')
            .addClass('nav-link')
            .attr('id', 'themeToggle')
            .html('<i class="nav-icon fas fa-moon"></i><p>Dark Mode</p>');
        
        $('.nav-sidebar').prepend($('<li>').addClass('nav-item').append(themeBtn));
    }
    
    $('#themeToggle').on('click', function(e) {
        e.preventDefault();
        $('body').toggleClass('dark-mode');
        
        const isDark = $('body').hasClass('dark-mode');
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
        
        $(this).find('i').toggleClass('fa-moon fa-sun');
        $(this).find('p').text(isDark ? 'Light Mode' : 'Dark Mode');
    });
    
    // Update icon based on current theme
    if ($('body').hasClass('dark-mode')) {
        $('#themeToggle i').removeClass('fa-moon').addClass('fa-sun');
        $('#themeToggle p').text('Light Mode');
    }
});
