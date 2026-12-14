
document.addEventListener('DOMContentLoaded', function () {

    const menuToggle = document.getElementById('studentShellToggle');
    const navigation = document.getElementById('studentShellNavigation');

    if (!menuToggle || !navigation) {
        return;
    }

    menuToggle.addEventListener('click', function () {

        const isOpen = navigation.classList.toggle('is-open');

        menuToggle.classList.toggle('is-active', isOpen);
        menuToggle.setAttribute('aria-expanded', isOpen);

    });

    const navigationLinks = navigation.querySelectorAll('a');

    navigationLinks.forEach(function (link) {

        link.addEventListener('click', function () {

            navigation.classList.remove('is-open');
            menuToggle.classList.remove('is-active');
            menuToggle.setAttribute('aria-expanded', 'false');

        });

    });

    document.addEventListener('click', function (event) {

        if (
            !navigation.contains(event.target) &&
            !menuToggle.contains(event.target)
        ) {

            navigation.classList.remove('is-open');
            menuToggle.classList.remove('is-active');
            menuToggle.setAttribute('aria-expanded', 'false');

        }

    });

    window.addEventListener('resize', function () {

        if (window.innerWidth > 760) {

            navigation.classList.remove('is-open');
            menuToggle.classList.remove('is-active');
            menuToggle.setAttribute('aria-expanded', 'false');

        }

    });

});
