# source layout

Everything is in `src/`. `style.scss` and `main.js` are the only entry points and just import the pieces below.

```
src/
  style.scss            index of all SCSS, in cascade order (later wins on equal specificity)
  main.js               index of all JS
  editor.scss           (empty) reserved for editor styles
  scss/
    helpers/            mixins (lg-screen, xlg-screen, md-screen)
    base/               fonts and element defaults
    layout/             CMS chrome: content area, header, header tabs, left menu
    components/         reusable pieces: alerts, buttons, form fields, gridfield/*, tab pane, tasks ...
    pages/              specific CMS sections: add page, archives, files, site tree
    third-party/        fixes for other modules (userforms, elemental, linkfield, bulk manager ...)
  js/
    tabs/               remembers the active tab (storage.js, apply-saved-tab.js, index.js)
    loading.js          fade in / out of the CMS loading container
    tabs-dropdown.js    header tabs that do not fit in one row (e.g. a ModelAdmin with many models) become a dropdown
    files-view-preference.js   remembers thumbnails / list view in Files
  _disabled/            commented-out code kept for reference; NOT imported
```

Tabs dropdown (`js/tabs-dropdown.js`, CSS in `scss/layout/content-header-tabs.scss`):
- Applies to every `.cms-content-header-tabs` (ModelAdmin models, Settings, record edit forms). It only switches when the tabs wrap onto a second row, so pages with a few tabs look the same.
- The dropdown clicks the matching tab link, so AJAX loading and the saved-tab logic work as before. The tab list is only hidden (`visibility: hidden`), so the script can keep measuring whether it fits, and the tabs return when there is room (wider screen, panel collapsed).
- To limit it to one area, change `CONTAINER` in the script (e.g. `#ModelAdmin .cms-content-header-tabs`).

Colours (`src/scss/helpers/_colors.scss`):
- Use the official CMS variables (`--bs-white`, `--bs-indigo`, `--bs-yellow`, `--bs-success`, `--bs-secondary`, `--bs-body-color`, `--bs-border-color`, ...). They are defined in `vendor/silverstripe/admin/client/dist/styles/bundle.css` (`:root`).
- For transparency use the channel variables: `rgb(var(--bs-black-rgb) / 26%)`. Only some exist (black, white, primary, secondary, success, info, warning, danger, light, dark, body-color).
- Colours with no official match are `--cmsn-*` custom properties in `_colors.scss`. Do not put loose hex values in the other SCSS files.
- Do not use `--indigo`, `--grey`, `--light`, `--red`: Silverstripe 4 names that do not exist in Silverstripe 5. Two are still in the SCSS (see the TODO comments in `layout/content-header.scss` and `layout/content-header-tabs.scss`).
- `dist/css/app_task-runner.css` is hand-written, so it still uses hex values.

Notes:
- `dist/css/app_task-runner.css` is hand-maintained (not built). `_config/config.yml` loads it on the `dev/tasks` page. Keep it in sync with `scss/components/task-runner.scss`.
- `fieldset.grid-field.ss-gridfield` is declared twice in `components/gridfield/fieldset.scss`. The second block overrides the first, so keep the order.

# how to build dist?

- install in composer.json
```json
  "require-dev": {
    "sunnysideup/sswebpack_engine_only": "dev-master",
  },

```

then add the following into a bash file to run from the root of the project:
```shell
echo '------------------------------'
echo ' run build'
echo '------------------------------'
cd themes/sswebpack_engine_only/
npm install
npm run build --theme_dir=vendor/sunnysideup/cms-niceties/client --include_jquery=no
echo '------------------------------'

```
