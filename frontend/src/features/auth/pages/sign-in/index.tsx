import { Separator } from "@/components/ui/separator";
import SignInFormFields from "./form";
import SignInHeader from "./header";

export default function SignInPage() {
  return (
    <div className="flex w-full flex-1 flex-col lg:w-1/2">
      <title>Sign In · APILogger</title>
      <div className="mx-auto flex w-full max-w-md flex-1 flex-col justify-center">
        <SignInHeader />
        <Separator className="mb-5 sm:mb-8 dark:bg-gray-800" />
        <SignInFormFields />
      </div>
    </div>
  );
}
