function validateEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}
function validateForm(form) {
    var valid = true;
    form.querySelectorAll('[required]').forEach(function(f) {
        var err = f.closest('.form-group')?.querySelector('.error-text');
        if (!f.value.trim()) { if (err) err.textContent = 'This field is required'; valid = false; }
        else if (err) err.textContent = '';
    });
    return valid;
}
