function updatePerPage(val) {
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', val);
    window.location.href = url.toString();
}

function submitSearch() {
    const val = document.getElementById('searchInput')?.value || '';
    const url = new URL(window.location.href);
    if (val) {
        url.searchParams.set('search', val);
    } else {
        url.searchParams.delete('search');
    }
    window.location.href = url.toString();
}

document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('searchInput')?.addEventListener('keypress', function (e) {
        if (e.key === 'Enter') {
            submitSearch();
        }
    });
});
