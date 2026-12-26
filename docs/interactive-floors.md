# Interactive buildings in RAMZA

In Blender create one Empty per storey. Parent each storey's geometry to its Empty, including the slab, walls and room groups. Keep the Empty groups separate, with the building assembled at its normal height. Use Blender Z up and export glTF with the default Y up.

Under Object Properties → Custom Properties set the following values on the objects themselves.

| Object | Property | Type | Example |
| --- | --- | --- | --- |
| Storey | ramzaFloor | Integer | 0 for ground, 1 for first, -1 for basement |
| Storey | ramzaLabel | String, optional | Upper gallery |
| Roof group | ramzaFloor | String | roof |
| Top-level landscape group | ramzaSite | Boolean | true |
| Room inside a storey | ramzaRoom | String | Library |
| Room | ramzaUse | String, optional | Reading and storytelling |

Give each room a selectable floor surface and parent its furniture to the same room. Use separate objects for the roof and ceilings so they do not cover the rooms. Keep the site group independent of the storeys. A model needs at least two distinct integer levels from -999 to 999. Untagged models retain the ordinary viewer.

Export GLB 2.0 with Include → Custom Properties enabled, simple materials, no textures, animations, compression, external files or extensions. Keep the model under 10 MB, at most 500 nodes and at most 2 million total accessor entries. In My Work choose Project sections → 3D model, upload the GLB and preview. Test floor selection by tapping the facade, check the room list, then test Exploded view and Full building.
