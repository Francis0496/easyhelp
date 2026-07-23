document.addEventListener('DOMContentLoaded', () => {
    const navigation = document.querySelector('.nav-disclosure');
    const mobile = window.matchMedia('(max-width: 700px)');

    const syncNavigation = () => {
        if (!navigation) {
            return;
        }

        navigation.open = !mobile.matches;
    };

    syncNavigation();
    mobile.addEventListener('change', syncNavigation);
});
