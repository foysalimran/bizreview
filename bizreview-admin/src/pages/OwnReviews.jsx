import { useEffect, useState } from "react";
import { MessageSquareQuote } from "lucide-react";

import SearchSelect from "@/components/fields/SearchSelect";
import { api } from "@/lib/api";
import { __ } from "@/lib/i18n";
import RecordList, { RatingCell, TitleCell, platformName } from "@/components/RecordList";
import { HAS_CATEGORIES } from "@/edition";

const columns = [
  { key: "title", label: __("Review", "bizreview"), render: (item, inTrash) => <TitleCell item={item} type="reviews" inTrash={inTrash} /> },
  { key: "rating", label: __("Rating", "bizreview"), render: (item) => <RatingCell value={item.rating} /> },
  { key: "platform", label: __("Platform", "bizreview"), render: platformName },
  ...(HAS_CATEGORIES ? [{ key: "categories", label: __("Categories", "bizreview"), render: (item) => item.categories.join(", ") || "—" }] : []),
  { key: "date", label: __("Added", "bizreview"), render: (item) => <span className="whitespace-nowrap">{item.date}</span> },
];

/** Reviews and testimonials the user added. */
export default function OwnReviews() {
  const [categories, setCategories] = useState([]);
  const [category, setCategory] = useState("");

  useEffect(() => {
    if (!HAS_CATEGORIES) return;
    api("/categories")
      .then((d) => setCategories(d.items))
      .catch(() => setCategories([]));
  }, []);

  return (
    <RecordList
      type="reviews"
      icon={MessageSquareQuote}
      columns={columns}
      back={{ to: "/reviews", label: __("All reviews", "bizreview") }}
      filter={{ category }}
      filterControl={
        categories.length > 0 && (
          <div className="w-44">
            <SearchSelect
              clearable
              options={categories.map((c) => ({ value: String(c.id), label: c.name }))}
              value={category}
              onChange={setCategory}
              placeholder={__("All categories", "bizreview")}
            />
          </div>
        )
      }
      bulk={(run) =>
        categories.length > 0 && (
          <div className="w-48">
            <SearchSelect
              options={categories.map((c) => ({ value: String(c.id), label: c.name }))}
              value=""
              onChange={(id) => id && run("category", { category: Number(id) })}
              placeholder={__("Add to category…", "bizreview")}
            />
          </div>
        )
      }
      text={{
        title: __("Your own reviews", "bizreview"),
        subtitle: __("Reviews and testimonials you add yourself.", "bizreview"),
        add: __("Add review", "bizreview"),
        search: __("Search reviews…", "bizreview"),
        empty: __("No reviews of your own yet", "bizreview"),
        emptyText: __("Add the first review a customer sent you.", "bizreview"),
      }}
    />
  );
}
