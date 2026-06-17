function ajaxRequest(url, data, callback) {
    fetch(url, { method:'POST', body:data instanceof FormData ? data : new URLSearchParams(data) })
    .then(function(r) { return r.json().catch(function() { return { success: false, message: 'Invalid server response' }; }); })
    .then(function(d) { if (callback) callback(d); })
    .catch(function(e) { if (callback) callback({ success: false, message: e.message }); });
}
