
<!-- resources/js/Components/NewsSection.vue -->
<script setup>
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';
import { router } from '@inertiajs/vue3';

const news = ref([]);
const loading = ref(false);
const errorMessage = ref('');

const placeholderImage = '/assets/placeholder-news.jpg';

// Fetch public news
const fetchNews = async () => {
    loading.value = true;
    errorMessage.value = '';

    try {
        const response = await axios.get('/public/news');

        const articles = response.data.data || [];

        news.value = articles.map(item => ({
            ...item,

            // Laravel already provides the complete image URL.
            image: item.image_url || item.image || null
        }));

    } catch (error) {
        console.error('Failed to fetch news:', error);
        errorMessage.value = 'Unable to load news articles.';
        news.value = [];
    } finally {
        loading.value = false;
    }
};

// Category colors
const getCategoryColor = (category) => {
    const colors = {
        Training: 'bg-blue-100 text-blue-700',
        Event: 'bg-purple-100 text-purple-700',
        Report: 'bg-green-100 text-green-700',
        Reports: 'bg-green-100 text-green-700',
        Guidelines: 'bg-orange-100 text-orange-700',
        Partnership: 'bg-indigo-100 text-indigo-700',
        Announcement: 'bg-red-100 text-red-700',
        Accident: 'bg-yellow-100 text-yellow-700',
        Incidents: 'bg-gray-200 text-gray-800'
    };

    return colors[category] || 'bg-gray-100 text-gray-700';
};

// Handle broken images
const handleImageError = (event) => {
    event.target.onerror = null;
    event.target.src = placeholderImage;
};

onMounted(fetchNews);

// Navigate to news details
const goToDetails = (id) => {
    router.visit(`/all-news/${id}`);
};

// View all news
const viewAllDetails = () => {
    router.visit('/all-news');
};

// Display only three articles
const limitedNews = computed(() => news.value.slice(0, 3));

// Trim text
const trimText = (text, length) => {
    if (!text) return '';

    return text.length > length
        ? text.substring(0, length) + '...'
        : text;
};
</script>

<template>
    <div class="bg-white rounded-2xl shadow-xl p-6 md:p-8">

        <!-- Header -->
        <div class="flex justify-between items-center mb-6">
            <div>
                <h2 class="text-2xl md:text-3xl font-bold text-gray-900">
                    Latest News
                </h2>
            </div>

            <button
                @click="viewAllDetails"
                class="inline-flex items-center gap-1 text-teal-600 text-sm font-medium"
            >
                All

                <svg class="w-4 h-4" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="2" d="M9 5l7 7-7 7">
                    </path>
                </svg>
            </button>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="py-12 text-center text-gray-500">
            <div class="animate-spin rounded-full h-10 w-10 border-b-2 border-teal-600 mx-auto"></div>
            <p class="mt-3">Loading latest news...</p>
        </div>

        <!-- Error -->
        <div v-else-if="errorMessage" class="py-8 text-center text-red-500">
            {{ errorMessage }}
        </div>

        <!-- No News -->
        <div v-else-if="limitedNews.length === 0"
            class="py-8 text-center text-gray-500">
            No news articles available.
        </div>

        <!-- News Grid -->
        <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

            <div
                v-for="item in limitedNews"
                :key="item.id"
                class="group cursor-pointer"
            >

                <!-- Image -->
                <div class="relative h-48 overflow-hidden rounded-xl bg-gray-100">

                    <img
                        :src="item.image || placeholderImage"
                        :alt="item.title || 'News image'"
                        class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                        @error="handleImageError"
                    />

                    <!-- Category -->
                    <div class="absolute top-3 left-3">
                        <span
                            :class="[
                                'px-2 py-1 rounded-full text-xs font-semibold',
                                getCategoryColor(item.category)
                            ]"
                        >
                            {{ item.category }}
                        </span>
                    </div>
                </div>

                <!-- Content -->
                <div class="mt-4">

                    <div class="flex items-center gap-3 text-sm text-gray-500 mb-2">
                        <span>{{ item.date?.split('T')[0] }}</span>
                        <span v-if="item.read_time">•</span>
                        <span>{{ item.read_time }}</span>
                    </div>

                    <h3 class="text-lg font-bold text-gray-900 group-hover:text-teal-600 transition-colors mb-2">
                        {{ trimText(item.title,15) }}
                    </h3>

                    <p class="text-gray-600 text-sm line-clamp-2">
                        {{ trimText(item.summary, 120) }}
                    </p>

                    <button
                        @click="goToDetails(item.id)"
                        class="inline-flex items-center gap-1 text-teal-600 text-sm font-medium mt-3"
                    >
                        Read more

                        <svg class="w-4 h-4" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                stroke-width="2" d="M9 5l7 7-7 7">
                            </path>
                        </svg>
                    </button>

                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
