

const toggleMenu = (menu) => {
    console.log('Toggle menu (menu: ' + menu + ')')

    if (menu.checkVisibility()) {
        menu.style.display = 'none'
    }
    else {
        menu.style.display = 'block'
    }
}

window.addEventListener('DOMContentLoaded', () => {
    const menuButton = document.getElementById('menu-button')
    const menu = document.getElementById('menu')

    menuButton.addEventListener('click', () => toggleMenu(menu))
})