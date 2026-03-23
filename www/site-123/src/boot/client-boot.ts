import { defineBoot } from '#q-app/wrappers';
import { useOptionsStore } from 'src/stores/options.store';

export default defineBoot(({ store }) => {
  const optionsStore = useOptionsStore(store);
  void optionsStore.fetchOptions();
});
