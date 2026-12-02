(function (wp) {
  const { registerBlockType } = wp.blocks;
  const { InnerBlocks, InspectorControls, useBlockProps } = wp.blockEditor;
  const { PanelBody, SelectControl, TextareaControl, TextControl, ToggleControl } = wp.components;
  const { useSelect } = wp.data;
  const { createElement, useEffect } = wp.element;
  const exerciseBlock = "lau-performance-training/draw-exercise";
  const anchorPattern = /^oefening-[a-z0-9-]+$/;
  const save = () => createElement(InnerBlocks.Content);

  registerBlockType("lau-performance-training/exercise-draw", {
    edit({ attributes, setAttributes }) {
      return createElement(
        "div",
        useBlockProps(),
        createElement(
          InspectorControls,
          null,
          createElement(
            PanelBody,
            { title: "Trekking" },
            createElement(TextControl, {
              label: "Titel keuzehulp",
              placeholder: "Stel je training samen",
              value: attributes.pickerTitle,
              onChange: (pickerTitle) => setAttributes({ pickerTitle }),
            }),
            createElement(TextareaControl, {
              label: "Korte toelichting",
              rows: 3,
              value: attributes.pickerDescription,
              onChange: (pickerDescription) => setAttributes({ pickerDescription }),
            }),
            createElement(TextControl, {
              label: "Aantal te kiezen oefeningen",
              type: "number",
              min: 1,
              step: 1,
              value: String(attributes.count),
              onChange(value) {
                const count = Number(value);
                if (Number.isSafeInteger(count) && count > 0) {
                  setAttributes({ count });
                }
              },
            }),
            createElement(ToggleControl, {
              label: "Toon vinkje",
              help: "Stel per oefening in of die alleen meetelt als het vinkje aanstaat.",
              checked: attributes.gymFilter,
              onChange: (gymFilter) => setAttributes({ gymFilter }),
            }),
            attributes.gymFilter &&
              createElement(TextControl, {
                label: "Tekst bij het vinkje",
                placeholder: "Ik ben in de gym",
                value: attributes.filterLabel,
                onChange: (filterLabel) => setAttributes({ filterLabel }),
              }),
          ),
        ),
        createElement(InnerBlocks, {
          allowedBlocks: [exerciseBlock],
          template: [[exerciseBlock]],
        }),
      );
    },
    save,
  });

  registerBlockType(exerciseBlock, {
    edit({ attributes, clientId, setAttributes }) {
      const { anchor } = attributes;
      const duplicate = useSelect(
        (select) => {
          const editor = select("core/block-editor");
          const firstWithAnchor = editor
            .getBlocksByName(exerciseBlock)
            .find((id) => editor.getBlockAttributes(id)?.anchor === anchor);
          return Boolean(firstWithAnchor && firstWithAnchor !== clientId);
        },
        [anchor, clientId],
      );

      useEffect(() => {
        if (!anchorPattern.test(anchor) || duplicate) {
          setAttributes({ anchor: `oefening-${clientId}` });
        }
      }, [anchor, clientId, duplicate, setAttributes]);

      return createElement(
        "section",
        useBlockProps(),
        createElement(TextControl, {
          label: "Titel",
          value: attributes.title,
          onChange: (title) => setAttributes({ title }),
        }),
        createElement(TextControl, {
          label: "Herhalingen",
          value: attributes.repetitions,
          onChange: (repetitions) => setAttributes({ repetitions }),
        }),
        createElement(TextControl, {
          label: "Gewicht",
          value: attributes.weight,
          onChange: (weight) => setAttributes({ weight }),
        }),
        createElement(ToggleControl, {
          label: "Meenemen in de keuzehulp",
          help: "De oefening blijft in de tabel en instructies staan.",
          checked: attributes.includeInDraw,
          onChange: (includeInDraw) => setAttributes({ includeInDraw }),
        }),
        createElement(SelectControl, {
          label: "Beschikbaarheid",
          help: "Bij gebruik van een vinkje doen alleen oefeningen met een ingestelde beschikbaarheid mee.",
          value: attributes.equipment,
          options: [
            { label: "Nog niet ingesteld", value: "" },
            { label: "Ook zonder vinkje beschikbaar", value: "outside-gym" },
            { label: "Alleen als het vinkje aanstaat", value: "gym" },
          ],
          onChange: (equipment) => setAttributes({ equipment }),
        }),
        createElement(InnerBlocks, {
          template: [["core/paragraph", { placeholder: "Schrijf de uitleg…" }]],
        }),
      );
    },
    save,
  });
})(window.wp);
