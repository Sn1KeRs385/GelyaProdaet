<template>
  <div class="h-full text-base-content">
    <!-- HEADER -->
    <div id="header" class="w-full fixed top-0 left-0 z-40 bg-white h-92 flex flex-col shadow-sm">
      <div class="flex items-center justify-between px-4 pt-2 h-9">
        <span class="text-xs font-light tracking-wider text-primary">{{ currentTime }}</span>
        <div class="flex gap-3 items-center">
          <i class="fa-solid fa-signal text-primary text-xs"></i>
          <i class="fa-solid fa-wifi text-primary text-xs"></i>
          <span class="inline-flex items-center bg-white rounded-full px-1 py-0.5 text-[10px] font-medium text-primary border border-primary">58%</span>
        </div>
      </div>
      <div class="flex items-center px-4 pt-2 pb-2">
        <button class="mr-2 text-primary flex items-center justify-center w-9 h-9 rounded-xl bg-white border-2 border-gray-300">
          <i class="fa-solid fa-chevron-left"></i>
        </button>
        <div class="flex-1 flex items-center bg-gray-50 rounded-xl border-2 border-gray-200 px-3 py-2">
          <i class="fa-solid fa-magnifying-glass text-gray-400 mr-2"></i>
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Search products"
            class="input-field border-0 bg-transparent p-0"
          />
        </div>
      </div>
    </div>

    <!-- MAIN CATALOG CONTENT -->
    <main id="main-catalog" class="pt-[100px] pb-[120px] relative z-10">
      <!-- Breadcrumb + Title + Filter Bar -->
      <div id="catalog-header" class="px-4 mb-1">
        <div id="breadcrumb-nav" class="flex items-center gap-1 text-xs text-[#9696B1] mb-1">
          <span class="text-[#604AEC] font-medium">Home</span>
          <i class="fa-solid fa-chevron-right text-[10px] mx-1"></i>
          <span>Shop By Category</span>
          <i class="fa-solid fa-chevron-right text-[10px] mx-1"></i>
          <span class="text-[#222] font-medium">Clothing for Kids</span>
        </div>
        <div class="flex flex-col gap-1">
          <span class="text-[20px] font-medium text-[#222]">Clothing for Kids</span>
          <span class="text-sm text-[#888] font-light">{{ totalProducts }} products</span>
        </div>
        <div class="flex items-center justify-between mt-3 mb-2">
          <button
            @click="toggleSortDropdown"
            class="flex items-center gap-1 text-primary text-sm font-medium"
          >
            <i class="fa-solid fa-arrow-up-wide-short"></i>
            <span>{{ currentSort?.label || 'Sort' }}</span>
            <i class="fa-solid fa-chevron-down text-xs ml-1"></i>
          </button>
          <button
            @click="showFilters = true"
            class="flex items-center gap-1 text-primary text-sm font-medium"
          >
            <i class="fa-solid fa-sliders"></i>
            <span>Filters</span>
          </button>
        </div>

        <!-- Horizontal Filter Pills -->
        <div class="flex gap-2 overflow-x-auto pb-2 scrollbar-hide">
          <button
            v-for="type in selectedTypes"
            :key="type.id"
            @click="removeFilter('type', type.id)"
            class="px-4 py-2 bg-primary border-2 border-primary rounded-full text-sm font-medium shadow-sm text-white flex items-center gap-1"
          >
            {{ type.title }}
            <i class="fa-solid fa-xmark text-xs"></i>
          </button>
          <button
            v-for="size in selectedSizes"
            :key="size.id"
            @click="removeFilter('size', size.id)"
            class="px-4 py-2 bg-primary border-2 border-primary rounded-full text-sm font-medium shadow-sm text-white flex items-center gap-1"
          >
            {{ size.title }}
            <i class="fa-solid fa-xmark text-xs"></i>
          </button>
          <button
            @click="showFilters = true"
            class="px-4 py-2 bg-white border-2 border-gray-300 rounded-full text-sm font-medium shadow-sm flex items-center gap-1 text-gray-700"
          >
            Size <i class="fa-solid fa-chevron-down text-xs"></i>
          </button>
          <button
            @click="showFilters = true"
            class="px-4 py-2 bg-white border-2 border-gray-300 rounded-full text-sm font-medium shadow-sm flex items-center gap-1 text-gray-700"
          >
            More <i class="fa-solid fa-chevron-down text-xs"></i>
          </button>
        </div>
      </div>

      <!-- LOADING STATE -->
      <div v-if="loading" class="flex justify-center items-center py-8">
        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-[#604AEC]"></div>
      </div>

      <!-- ERROR STATE -->
      <div v-else-if="error" class="px-4 py-8 text-center">
        <div class="text-red-500 mb-2">
          <i class="fa-solid fa-exclamation-triangle text-2xl"></i>
        </div>
        <p class="text-gray-600 mb-4">{{ error }}</p>
                 <button
           @click="() => fetchProducts(true)"
           class="px-4 py-2 bg-[#604AEC] text-white rounded-lg"
         >
           Try Again
         </button>
      </div>

      <!-- PRODUCT GRID -->
      <div v-else id="product-grid" class="flex flex-col gap-4 px-4">
        <div
          v-for="product in products"
          :key="product.id"
          class="card relative"
        >
          <!-- Product badges -->
          <div class="absolute top-3 left-3 z-10">
            <span
              v-if="getProductBadge(product)"
              :class="getBadgeClass(product)"
              class="text-white text-[11px] px-2 py-0.5 rounded-full font-medium shadow"
            >
              {{ getProductBadge(product) }}
            </span>
          </div>

          <!-- Favorite button -->
          <button class="absolute top-3 right-3 z-10 w-7 h-7 rounded-full bg-white flex items-center justify-center border-2 border-[#D3D3D3]">
            <i class="fa-regular fa-heart text-[#FF5C96]"></i>
          </button>

          <!-- Product image -->
          <img
            :src="getProductImage(product)"
            :alt="product.title"
            class="rounded-xl w-full h-[120px] object-cover mb-3"
          />

          <!-- Product type -->
          <div class="flex items-center gap-2 mb-1">
            <span class="bg-[#F7F7FB] text-[#604AEC] font-medium text-[11px] px-2 py-0.5 rounded-full border-2 border-[#D3D3D3]">
              {{ product.type?.title || 'Product' }}
            </span>
          </div>

          <!-- Product title -->
          <div class="font-medium text-base mb-1 text-[#222] leading-tight">
            {{ product.title }}
          </div>

          <!-- Country and brand -->
          <div class="flex flex-row items-center gap-2 mb-1">
            <span class="text-xs text-[#888] font-light">{{ product.country?.title || 'Unknown' }}</span>
            <span class="text-xs text-[#604AEC] font-medium">{{ product.brand?.title || 'No brand' }}</span>
          </div>

          <!-- Price -->
          <div class="flex items-center gap-2 mb-2">
            <span class="font-semibold text-[16px] text-[#222]">
              ₽{{ getMinPrice(product) }}
            </span>
            <span
              v-if="hasDiscount(product)"
              class="text-xs text-[#FF5C96] line-through"
            >
              ₽{{ getOriginalPrice(product) }}
            </span>
          </div>

          <!-- Available options -->
          <div class="flex flex-col gap-1 mb-2">
            <span class="text-xs text-[#888] font-light">
              {{ getAvailableOptionsLabel(product) }}:
            </span>
            <div class="flex flex-wrap gap-2">
              <span
                v-for="(option, index) in getAvailableOptions(product)"
                :key="index"
                class="px-2 py-0.5 text-xs rounded-full border-2 border-[#D3D3D3] bg-[#F7F7FB] text-[#222]"
              >
                {{ option }}
              </span>
              <span
                v-if="getAvailableOptions(product).length > 2"
                class="px-2 py-0.5 text-xs rounded-full border-2 border-[#D3D3D3] bg-[#F7F7FB] text-[#222]"
              >
                More
              </span>
            </div>
          </div>

          <!-- Add to cart button -->
          <button class="btn-secondary mt-2 w-full">
            <i class="fa-solid fa-cart-shopping text-base"></i>
            Add to Cart
          </button>
        </div>
      </div>

      <!-- PAGINATION/INFINITE SCROLL -->
      <div v-if="!loading && products.length > 0 && hasMore" class="w-full flex items-center justify-center mt-6">
        <button
          @click="loadMore"
          :disabled="loadingMore"
          class="btn-primary rounded-full disabled:opacity-50"
        >
          {{ loadingMore ? 'Loading...' : 'Show More' }}
        </button>
      </div>
    </main>

    <!-- FILTER DRAWER (Mobile) -->
    <div
      v-if="showFilters"
      class="fixed inset-0 z-[100] bg-black bg-opacity-30 transition-all"
      style="backdrop-filter: blur(2px);"
      @click="showFilters = false"
    >
      <div
        class="absolute bottom-0 left-0 w-full bg-white rounded-t-2xl p-4 pb-8 shadow-lg"
        @click.stop
      >
        <div class="flex items-center justify-between mb-2">
          <span class="text-[19px] font-medium text-[#604AEC]">Filters</span>
          <button
            @click="showFilters = false"
            class="w-9 h-9 flex items-center justify-center rounded-full bg-[#F7F7FB] border-2 border-[#D3D3D3]"
          >
            <i class="fa-solid fa-xmark text-lg text-[#604AEC]"></i>
          </button>
        </div>

        <div class="space-y-5">
          <!-- Filter Section: Type -->
          <div v-if="optionsByGroup.types">
            <div class="text-sm font-medium mb-2 text-[#222]">Type</div>
            <div class="flex flex-wrap gap-2">
              <button
                v-for="type in optionsByGroup.types"
                :key="type.id"
                @click="toggleFilter('type', type)"
                :class="isFilterSelected('type', type.id) ? 'border-[#604AEC] bg-[#F7F7FB] text-[#604AEC]' : 'border-[#D3D3D3] bg-white text-[#222]'"
                class="px-3 py-1 rounded-full border-2 font-medium text-xs"
              >
                {{ type.title }}
              </button>
            </div>
          </div>

          <!-- Filter Section: Size -->
          <div v-if="optionsByGroup.sizes">
            <div class="text-sm font-medium mb-2 text-[#222]">Size</div>
            <div class="flex flex-wrap gap-2">
              <button
                v-for="size in optionsByGroup.sizes"
                :key="size.id"
                @click="toggleFilter('size', size)"
                :class="isFilterSelected('size', size.id) ? 'border-[#604AEC] bg-[#F7F7FB] text-[#604AEC]' : 'border-[#D3D3D3] bg-white text-[#222]'"
                class="px-3 py-1 rounded-full border-2 font-medium text-xs"
              >
                {{ size.title }}
              </button>
            </div>
          </div>

          <!-- Filter Section: Country -->
          <div v-if="optionsByGroup.countries">
            <div class="text-sm font-medium mb-2 text-[#222]">Country of Origin</div>
            <div class="flex flex-wrap gap-2">
              <button
                v-for="country in optionsByGroup.countries"
                :key="country.id"
                @click="toggleFilter('country', country)"
                :class="isFilterSelected('country', country.id) ? 'border-[#604AEC] bg-[#F7F7FB] text-[#604AEC]' : 'border-[#D3D3D3] bg-white text-[#222]'"
                class="px-3 py-1 rounded-full border-2 font-medium text-xs"
              >
                {{ country.title }}
              </button>
            </div>
          </div>

          <!-- Filter Section: Brand -->
          <div v-if="optionsByGroup.brands">
            <div class="text-sm font-medium mb-2 text-[#222]">Brand</div>
            <div class="flex flex-wrap gap-2">
              <button
                v-for="brand in optionsByGroup.brands"
                :key="brand.id"
                @click="toggleFilter('brand', brand)"
                :class="isFilterSelected('brand', brand.id) ? 'border-[#604AEC] bg-[#F7F7FB] text-[#604AEC]' : 'border-[#D3D3D3] bg-white text-[#222]'"
                class="px-3 py-1 rounded-full border-2 font-medium text-xs"
              >
                {{ brand.title }}
              </button>
            </div>
          </div>
        </div>

        <button
          @click="applyFilters"
          class="mt-6 w-full py-3 rounded-full bg-[#604AEC] text-white font-medium text-base shadow"
        >
          Apply Filters
        </button>
      </div>
    </div>

    <!-- FOOTER NAVIGATION BAR -->
    <div id="footer" class="fixed bottom-0 left-0 w-full z-50 bg-white border-t border-[#E5E5E5]">
      <div class="flex justify-around items-center py-1.5">
        <span class="flex flex-col items-center text-[#604AEC] font-medium cursor-pointer">
          <i class="fa-solid fa-house text-xl"></i>
          <span class="text-xs mt-0.5">Home</span>
        </span>
        <span class="flex flex-col items-center text-[#C0B3EA] cursor-pointer">
          <i class="fa-solid fa-layer-group text-xl"></i>
          <span class="text-xs mt-0.5">Shop</span>
        </span>
        <span class="flex flex-col items-center text-[#C0B3EA] cursor-pointer">
          <i class="fa-solid fa-sparkles text-xl"></i>
          <span class="text-xs mt-0.5">New</span>
        </span>
        <span class="flex flex-col items-center text-[#C0B3EA] cursor-pointer">
          <i class="fa-solid fa-ranking-star text-xl"></i>
          <span class="text-xs mt-0.5">Top</span>
        </span>
        <span class="flex flex-col items-center text-[#C0B3EA] cursor-pointer">
          <i class="fa-regular fa-user text-xl"></i>
          <span class="text-xs mt-0.5">Account</span>
        </span>
      </div>
      <div class="flex items-center justify-center py-1">
        <span class="text-xs font-medium text-[#604AEC]">Up to 50% cashback · 30 days free</span>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue';
import { api } from 'src/boot/axios';
import { useOptionsStore } from 'src/stores/options.store';
import type OptionInterface from 'src/interfaces/api/option.interface';

// Interfaces
interface ProductItem {
  id: number;
  price: number;
  price_final: number;
  count: number;
  is_sold: boolean;
  is_for_sale: boolean;
  is_reserved: boolean;
  sold_at: string | null;
  created_at: string;
  updated_at: string;
  size: OptionInterface | null;
  size_year: OptionInterface | null;
  color: OptionInterface | null;
}

interface ProductFile {
  id: number;
  status: string;
  collection: string;
  original_filename: string;
  type: string | null;
  url: string | null;
  created_at: string;
  updated_at: string;
}

interface Product {
  id: number;
  title: string;
  slug: string;
  description: string | null;
  created_at: string;
  updated_at: string;
  type: OptionInterface;
  gender: OptionInterface;
  brand: OptionInterface | null;
  country: OptionInterface | null;
  files: ProductFile[];
  items: ProductItem[];
}

interface ApiResponse {
  data: Product[];
  meta: {
    page: number;
    per_page: number;
    total: number;
    total_pages: number;
    has_next: boolean;
    has_prev: boolean;
  };
}

// Stores
const optionsStore = useOptionsStore();

// Reactive data
const products = ref<Product[]>([]);
const loading = ref(false);
const loadingMore = ref(false);
const error = ref<string | null>(null);
const searchQuery = ref('');
const showFilters = ref(false);
const currentPage = ref(1);
const totalProducts = ref(0);
const hasMore = ref(true);

// Filters
const selectedTypes = ref<OptionInterface[]>([]);
const selectedSizes = ref<OptionInterface[]>([]);
const selectedCountries = ref<OptionInterface[]>([]);
const selectedBrands = ref<OptionInterface[]>([]);

// Sort options
const sortOptions = [
  { value: 'created_at:desc', label: 'Newest' },
  { value: 'created_at:asc', label: 'Oldest' },
  { value: 'price:asc', label: 'Price: Low to High' },
  { value: 'price:desc', label: 'Price: High to Low' },
  { value: 'popularity', label: 'Popularity' }
];

const currentSort = ref(sortOptions[4]); // Default to popularity
const showSortDropdown = ref(false);

// Computed
const currentTime = computed(() => {
  const now = new Date();
  return now.toLocaleTimeString('ru-RU', {
    hour: '2-digit',
    minute: '2-digit'
  });
});

const optionsByGroup = computed(() => {
  const options = optionsStore.options;
  if (!options) return {};
  return options.reduce((acc: Record<string, OptionInterface[]>, option) => {
    if (!acc[option.group_slug]) {
      acc[option.group_slug] = [];
    }
    acc[option.group_slug].push(option);
    return acc;
  }, {});
});

// Methods
const fetchProducts = async (reset = false) => {
  if (reset) {
    loading.value = true;
    currentPage.value = 1;
    products.value = [];
  } else {
    loadingMore.value = true;
  }

  error.value = null;

  try {
    const params = new URLSearchParams();

    // Pagination
    params.append('page', currentPage.value.toString());
    params.append('per_page', '20');

    // Filters
    if (selectedTypes.value.length > 0) {
      params.append('type_id', selectedTypes.value.map(t => t.id).join(','));
    }
    if (selectedSizes.value.length > 0) {
      params.append('size_id', selectedSizes.value.map(s => s.id).join(','));
    }
    if (selectedCountries.value.length > 0) {
      params.append('country_id', selectedCountries.value.map(c => c.id).join(','));
    }
    if (selectedBrands.value.length > 0) {
      params.append('brand_id', selectedBrands.value.map(b => b.id).join(','));
    }

         // Sort
     if (currentSort.value && currentSort.value.value !== 'popularity') {
       const [sortBy, sortDirection] = currentSort.value.value.split(':');
       if (sortBy && sortDirection) {
         params.append('sort_by', sortBy);
         params.append('sort_direction', sortDirection);
       }
     }

    // Search
    if (searchQuery.value.trim()) {
      // Note: API doesn't support search yet, but we can add it here when available
    }

    const response = await api.get<ApiResponse>(`/products?${params.toString()}`);

    if (reset) {
      products.value = response.data.data;
    } else {
      products.value.push(...response.data.data);
    }

    totalProducts.value = response.data.meta.total;
    hasMore.value = response.data.meta.has_next;

  } catch (err: any) {
    error.value = err.response?.data?.error || 'Failed to load products';
    console.error('Error fetching products:', err);
  } finally {
    loading.value = false;
    loadingMore.value = false;
  }
};

const loadMore = () => {
  if (!hasMore.value || loadingMore.value) return;
  currentPage.value++;
  fetchProducts();
};

const toggleFilter = (type: string, option: OptionInterface) => {
  const filterMap = {
    type: selectedTypes,
    size: selectedSizes,
    country: selectedCountries,
    brand: selectedBrands
  };

  const selectedArray = filterMap[type as keyof typeof filterMap];
  const index = selectedArray.value.findIndex(item => item.id === option.id);

  if (index > -1) {
    selectedArray.value.splice(index, 1);
  } else {
    selectedArray.value.push(option);
  }
};

const removeFilter = (type: string, optionId: number) => {
  const filterMap = {
    type: selectedTypes,
    size: selectedSizes,
    country: selectedCountries,
    brand: selectedBrands
  };

  const selectedArray = filterMap[type as keyof typeof filterMap];
  const index = selectedArray.value.findIndex(item => item.id === optionId);

  if (index > -1) {
    selectedArray.value.splice(index, 1);
    fetchProducts(true);
  }
};

const isFilterSelected = (type: string, optionId: number) => {
  const filterMap = {
    type: selectedTypes,
    size: selectedSizes,
    country: selectedCountries,
    brand: selectedBrands
  };

  const selectedArray = filterMap[type as keyof typeof filterMap];
  return selectedArray.value.some(item => item.id === optionId);
};

const applyFilters = () => {
  showFilters.value = false;
  fetchProducts(true);
};

const toggleSortDropdown = () => {
  showSortDropdown.value = !showSortDropdown.value;
};

// Product helper methods
const getProductImage = (product: Product): string => {
  const defaultImage = 'https://via.placeholder.com/300x200?text=No+Image';
  if (product.files && product.files.length > 0) {
    return product.files[0].url || defaultImage;
  }
  return defaultImage;
};

const getMinPrice = (product: Product): string => {
  if (!product.items || product.items.length === 0) return '0';
  const prices = product.items.map(item => item.price_final || item.price);
  return Math.min(...prices).toLocaleString();
};

const getOriginalPrice = (product: Product): string => {
  if (!product.items || product.items.length === 0) return '0';
  const prices = product.items.map(item => item.price);
  return Math.min(...prices).toLocaleString();
};

const hasDiscount = (product: Product): boolean => {
  if (!product.items || product.items.length === 0) return false;
  return product.items.some(item => item.price_final && item.price_final < item.price);
};

const getProductBadge = (product: Product): string | null => {
  if (!product.items || product.items.length === 0) return null;

  // Check if it's new (created within last 7 days)
  const createdDate = new Date(product.created_at);
  const weekAgo = new Date();
  weekAgo.setDate(weekAgo.getDate() - 7);

  if (createdDate > weekAgo) return 'New';
  if (hasDiscount(product)) return 'Sale';
  if (product.items.some(item => !item.is_sold)) return 'In stock';

  return null;
};

const getBadgeClass = (product: Product): string => {
  const badge = getProductBadge(product);
  switch (badge) {
    case 'New': return 'bg-[#C0B3EA]';
    case 'Sale': return 'bg-[#FFD600]';
    case 'In stock': return 'bg-[#FFB9E8]';
    default: return 'bg-[#FF5C96]';
  }
};

const getAvailableOptions = (product: Product): string[] => {
  if (!product.items || product.items.length === 0) return [];

  const sizes = product.items
    .filter(item => item.size)
    .map(item => item.size!.title)
    .filter((value, index, self) => self.indexOf(value) === index);

  const colors = product.items
    .filter(item => item.color)
    .map(item => item.color!.title)
    .filter((value, index, self) => self.indexOf(value) === index);

  return [...sizes, ...colors].slice(0, 2);
};

const getAvailableOptionsLabel = (product: Product): string => {
  if (!product.items || product.items.length === 0) return 'Options';

  const hasSizes = product.items.some(item => item.size);
  const hasColors = product.items.some(item => item.color);

  if (hasSizes && hasColors) return 'Available sizes & colors';
  if (hasSizes) return 'Available sizes';
  if (hasColors) return 'Available colors';

  return 'Options';
};

// Watchers
watch([selectedTypes, selectedSizes, selectedCountries, selectedBrands], () => {
  // Auto-apply filters when they change (optional)
  // fetchProducts(true);
}, { deep: true });

watch(currentSort, () => {
  if (currentSort.value) {
    fetchProducts(true);
  }
});

// Lifecycle
onMounted(async () => {
  await optionsStore.fetchOptions();
  await fetchProducts(true);
});
</script>

<style scoped>
body {
  font-family: 'Inter', sans-serif;
  background: #F7F7FB;
  color: #000;
}

::-webkit-scrollbar {
  display: none;
}

.scrollbar-hide {
  -ms-overflow-style: none;
  scrollbar-width: none;
}

.scrollbar-hide::-webkit-scrollbar {
  display: none;
}
</style>
