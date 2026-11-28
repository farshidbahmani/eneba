import type { ListingQueryState } from '../../api/listingQuery';
import { GENRE_OPTIONS, PLATFORM_OPTIONS, REGION_OPTIONS, SORT_OPTIONS } from '../../api/listingQuery';

interface StoreListingFiltersProps {
  state: ListingQueryState;
  onChange: (next: ListingQueryState) => void;
  showCollection: boolean;
}

function toggleValue(values: string[], value: string): string[] {
  return values.includes(value) ? values.filter((v) => v !== value) : [...values, value];
}

export function StoreListingFilters({ state, onChange, showCollection }: StoreListingFiltersProps) {
  const update = (partial: Partial<ListingQueryState>) => onChange({ ...state, ...partial });

  return (
    <aside className="store-filters" aria-label="Filter products">
      <h2 className="store-filters__title">Filters</h2>

      <fieldset className="store-filters__group">
        <legend>Sort</legend>
        <select
          className="store-filters__select"
          value={state.sort}
          onChange={(e) => update({ sort: e.target.value as ListingQueryState['sort'] })}
        >
          {SORT_OPTIONS.map((opt) => (
            <option key={opt.value} value={opt.value}>
              {opt.label}
            </option>
          ))}
        </select>
      </fieldset>

      <fieldset className="store-filters__group">
        <legend>Platform</legend>
        {PLATFORM_OPTIONS.map((platform) => (
          <label key={platform} className="store-filters__check">
            <input
              type="checkbox"
              checked={state.platform.includes(platform)}
              onChange={() => update({ platform: toggleValue(state.platform, platform) })}
            />
            {platform}
          </label>
        ))}
      </fieldset>

      <fieldset className="store-filters__group">
        <legend>Region</legend>
        {REGION_OPTIONS.map((region) => (
          <label key={region} className="store-filters__check">
            <input
              type="checkbox"
              checked={state.region.includes(region)}
              onChange={() => update({ region: toggleValue(state.region, region) })}
            />
            {region}
          </label>
        ))}
      </fieldset>

      <fieldset className="store-filters__group">
        <legend>Genre</legend>
        {GENRE_OPTIONS.map((genre) => (
          <label key={genre} className="store-filters__check">
            <input
              type="checkbox"
              checked={state.genre.includes(genre)}
              onChange={() => update({ genre: toggleValue(state.genre, genre) })}
            />
            {genre}
          </label>
        ))}
      </fieldset>

      <fieldset className="store-filters__group">
        <legend>Price (€ cents)</legend>
        <label className="store-filters__field">
          <span>Min</span>
          <input
            type="number"
            min={0}
            value={state.minPriceCents ?? ''}
            onChange={(e) =>
              update({
                minPriceCents: e.target.value === '' ? undefined : Number(e.target.value),
              })
            }
          />
        </label>
        <label className="store-filters__field">
          <span>Max</span>
          <input
            type="number"
            min={0}
            value={state.maxPriceCents ?? ''}
            onChange={(e) =>
              update({
                maxPriceCents: e.target.value === '' ? undefined : Number(e.target.value),
              })
            }
          />
        </label>
      </fieldset>

      {showCollection && state.collection ? (
        <p className="store-filters__collection">Collection: {state.collection}</p>
      ) : null}
    </aside>
  );
}