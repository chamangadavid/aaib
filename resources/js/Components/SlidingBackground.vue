
<!-- resources/js/Components/SlidingBackground.vue -->
<template>
    <div class="sliding-background">

        <!-- Sliding Images -->
        <div
            class="slideshow-container"
            :style="{ transform: `translateX(${currentOffset}%)` }"
        >
            <div
                v-for="(image, index) in slides"
                :key="image.id ?? index"
                class="slide"
                :style="{
                    backgroundImage: `url('${image.url}')`
                }"
            ></div>
        </div>

        <!-- Particle Canvas -->
        <canvas
            ref="particleCanvas"
            class="particle-canvas"
        ></canvas>

        <!-- Gradient Overlay -->
        <div class="gradient-overlay"></div>

    </div>
</template>

<script setup>
import {
    ref,
    computed,
    watch,
    onMounted,
    onUnmounted
} from 'vue'

// --------------------------------------------------
// PROPS: IMAGES FROM THE DATABASE
// --------------------------------------------------

const props = defineProps({
    images: {
        type: Array,
        default: () => []
    }
})

// Support both image URL strings and database image objects.
const slides = computed(() => {
    return props.images
        .map((item) => {
            if (typeof item === 'string') {
                return {
                    id: item,
                    url: item
                }
            }

            return {
                id: item.id,
                url: item.image ?? item.image_url ?? item.url
            }
        })
        .filter(item => item.url)
})

// --------------------------------------------------
// SLIDING ANIMATION
// --------------------------------------------------

const currentIndex = ref(0)
const currentOffset = ref(0)

let slideInterval = null

const startSlideshow = () => {
    if (slideInterval) {
        clearInterval(slideInterval)
        slideInterval = null
    }

    currentIndex.value = 0
    currentOffset.value = 0

    // No need to animate if there are zero or one images.
    if (slides.value.length <= 1) return

    slideInterval = setInterval(() => {
        currentIndex.value =
            (currentIndex.value + 1) % slides.value.length

        currentOffset.value = -currentIndex.value * 100
    }, 8000)
}

// Restart slideshow whenever the database images change.
watch(
    slides,
    () => {
        startSlideshow()
    },
    { immediate: true }
)

// --------------------------------------------------
// PARTICLE CANVAS
// --------------------------------------------------

const particleCanvas = ref(null)

let ctx = null
let particles = []
let animationFrame = null

// Particle class
class Particle {
    constructor(canvasWidth, canvasHeight) {
        this.x = Math.random() * canvasWidth
        this.y = Math.random() * canvasHeight

        this.size = Math.random() * 3 + 1

        this.speedX = (Math.random() - 0.5) * 0.5
        this.speedY = (Math.random() - 0.5) * 0.5 + 0.2

        this.opacity = Math.random() * 0.5 + 0.2

        this.color = `rgba(20, 184, 166, ${this.opacity})`
    }

    update(canvasWidth, canvasHeight) {
        this.x += this.speedX
        this.y += this.speedY

        if (this.x < 0 || this.x > canvasWidth) {
            this.x = Math.random() * canvasWidth
        }

        if (this.y < 0 || this.y > canvasHeight) {
            this.y = 0
            this.x = Math.random() * canvasWidth
        }
    }

    draw(context) {
        context.beginPath()

        context.arc(
            this.x,
            this.y,
            this.size,
            0,
            Math.PI * 2
        )

        context.fillStyle = this.color
        context.fill()
    }
}

// Initialize particles
const initParticles = () => {
    if (!particleCanvas.value) return

    const canvas = particleCanvas.value

    const width = window.innerWidth
    const height = window.innerHeight

    canvas.width = width
    canvas.height = height

    particles = []

    const particleCount = Math.min(
        150,
        Math.floor((width * height) / 10000)
    )

    for (let i = 0; i < particleCount; i++) {
        particles.push(new Particle(width, height))
    }
}

// Animate particles
const animateParticles = () => {
    if (!ctx || !particleCanvas.value) return

    ctx.clearRect(
        0,
        0,
        particleCanvas.value.width,
        particleCanvas.value.height
    )

    particles.forEach(particle => {
        particle.update(
            particleCanvas.value.width,
            particleCanvas.value.height
        )

        particle.draw(ctx)
    })

    animationFrame = requestAnimationFrame(animateParticles)
}

// Handle window resize
const handleResize = () => {
    if (!particleCanvas.value) return

    initParticles()
}

// --------------------------------------------------
// LIFECYCLE
// --------------------------------------------------

onMounted(() => {
    if (particleCanvas.value) {
        ctx = particleCanvas.value.getContext('2d')

        initParticles()
        animateParticles()
    }

    window.addEventListener('resize', handleResize)
})

onUnmounted(() => {
    if (slideInterval) {
        clearInterval(slideInterval)
    }

    if (animationFrame) {
        cancelAnimationFrame(animationFrame)
    }

    window.removeEventListener('resize', handleResize)
})
</script>

<style scoped>
.sliding-background {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    overflow: hidden;
    z-index: 0;
    background: #111827;
}

.slideshow-container {
    display: flex;
    width: 100%;
    height: 100%;
    transition: transform 1.5s cubic-bezier(0.4, 0, 0.2, 1);
    will-change: transform;
}

.slide {
    flex: 0 0 100%;
    width: 100%;
    height: 100%;
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
}

/* Particle Canvas */
.particle-canvas {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    z-index: 1;
}

/* Gradient Overlay */
.gradient-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;

    background: linear-gradient(
        135deg,
        rgba(0, 0, 0, 0.3) 0%,
        rgba(0, 0, 0, 0.2) 50%,
        rgba(0, 0, 0, 0.3) 100%
    );

    z-index: 1;
    pointer-events: none;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .gradient-overlay {
        background: linear-gradient(
            135deg,
            rgba(0, 0, 0, 0.4) 0%,
            rgba(0, 0, 0, 0.3) 50%,
            rgba(0, 0, 0, 0.4) 100%
        );
    }
}
</style>
