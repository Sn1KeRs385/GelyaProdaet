import { defineStore, acceptHMRUpdate } from 'pinia';
import { api } from 'src/boot/axios';
import type OptionInterface from 'src/interfaces/api/option.interface';
import { ref } from 'vue';

export const useOptionsStore = defineStore('options', () => {
  const options = ref<OptionInterface[]>([]);

  const fetchOptions = async () => {
    const response = await api.get('/options');
    options.value = response.data;
  };

  return {
    options,
    fetchOptions,
  };
});

if (import.meta.hot) {
  import.meta.hot.accept(acceptHMRUpdate(useOptionsStore, import.meta.hot));
}
