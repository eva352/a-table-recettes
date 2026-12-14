# À Table ! — Diagramme des entités

```mermaid
erDiagram
    User ||--o{ Recipe : "est auteur de"
    Category ||--o{ Recipe : "classe"
    Recipe ||--o{ RecipeIngredient : "contient"
    Ingredient ||--o{ RecipeIngredient : "est utilisé dans"

    User {
        int id PK
        string email
    }

    Recipe {
        int id PK
        string title
        text instructions
        int preptime
        int cookingTime "nullable"
        int servings
        string imageUrl "nullable"
        int author_id FK
        int category_id FK
    }

    Category {
        int id PK
        string name
    }

    Ingredient {
        int id PK
        string name
        string imageUrl "nullable"
    }

    RecipeIngredient {
        int id PK
        int recipe_id FK
        int ingredient_id FK
        decimal quantity "obligatoire"
        string unit "facultative"
    }
```

`RecipeIngredient` sert de table de liaison entre `Recipe` et `Ingredient`.
Une recette possède plusieurs ingrédients, et un même ingrédient peut servir dans
plusieurs recettes, avec une quantité et une unité différentes selon la recette.
L’unité est facultative. Le diagramme présente les champs utiles aux relations ;
`o{` signifie « zéro à plusieurs » et `||` signifie « exactement un ».
