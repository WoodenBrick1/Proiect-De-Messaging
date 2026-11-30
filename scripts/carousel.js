

const setCarousel = (carousel, images) => {


    if (images === 0) return

    for (const image of images) {
        carousel.appendChild(image)
    }

    setVisible(0, images)
}

const createImageElements = (imageFiles) => {

    const images = []

    for (const imageFile of imageFiles) {

        // console.log(imageFile)
        const imgElement = document.createElement('img')
        images.push(imgElement)
        imgElement.classList.add('carouselImage')
        imgElement.src = `images/${imageFile}`
        imgElement.style.display = 'None'
    }

    return images

}

const getCurrentImageIndex = (images) => {

    console.log('getCurrentImageIndex (images: ' + images + ')')
    for (let i = 0; i < images.length; i++) {
        if (images[i].checkVisibility()) {
            return i
        }
    }
}

const setVisible = (index, images) => {

    console.log('setVisible (index: ' + index + ' images: ' + images + ')')
    images[index].style.display = 'block'

    images.map((image, indexArr) => {
        if (indexArr !== index) {
            image.style.display = 'None'
        }
    })

    setDotHighlighted(index)
}


const setImageLeft = (index, images) => {

    console.log('setImageLeft Function, index: ' + index + ' images: ' + images)
    let newIndex;

    if (index === 0) {
        newIndex = images.length - 1
    } else {
        newIndex = index - 1;
    }


    setVisible(newIndex, images)
}

const setImageRight = (index, images) => {

    console.log('setImageRight Function, index: ' + index + ' images: ' + images)
    let newIndex;

    if (index === images.length - 1) {
        newIndex = 0
    } else {
        newIndex = index + 1;
    }

    setVisible(newIndex, images)
}


const createDotsElements = (dotContainer, length) => {

    const dotElements = []


    for (let i = 0; i < length; i++) {

        const dotElement = document.createElement('div')
        dotElement.classList.add('dot')

        dotElements.push(dotElement)
        dotContainer.appendChild(dotElement)
    }

    return dotElements;
}


const setDotHighlighted = (index) => {

    const dots = Array.from(document.getElementsByClassName('dot'))
    console.log('setDotHighlighted: index: ' + index + 'dots: ' + dots)

    for (let i = 0; i < dots.length; i++) {
        const dot = dots[i]

        if (dot.classList.contains('highlight') && index !== i) {
            dot.classList.remove('highlight')
        }
    }

    console.log(dots[index])
    dots[index].classList.add('highlight')
}


window.addEventListener('DOMContentLoaded', () => {
    const carousel = document.getElementById('carousel')
    const imageFiles = ['anime.jpg', 'celeste.png', 'games.jpg', 'coding.jpg']

    const images = createImageElements(imageFiles)


    const dotContainer = document.getElementById('dot-container')
    const dots = createDotsElements(dotContainer, images.length)
    console.log(dots)


    setCarousel(carousel, images)


    const leftButton = document.getElementById('left-button')
    const rightButton = document.getElementById('right-button')

    let userInteracted = false

    leftButton.addEventListener('click', () => {
        setImageLeft(getCurrentImageIndex(images), images)

        userInteracted = true

        setTimeout(() => userInteracted = false, 10000)

    })
    rightButton.addEventListener('click', () => {
        setImageRight(getCurrentImageIndex(images), images)

        userInteracted = true

        setTimeout(() => userInteracted = false, 10000)

    })

    setInterval(() => {
        if (userInteracted) return

        setImageRight(getCurrentImageIndex(images), images)
    }, 5000)
})